<?php

namespace VanguardLTE\Http\Controllers\Web\Frontend;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VanguardLTE\Http\Controllers\Controller;
use VanguardLTE\Game;
use VanguardLTE\Services\LegacyCompatibilityService;
use VanguardLTE\Services\LicenseService;

/**
 * Narrow compatibility responses for optional provider requests whose original
 * host is not part of a local game package.
 */
final class ProviderCompatibilityController extends Controller
{
    public function socketConfig(Request $request)
    {
        $this->licensedLocalGame($request);

        $secure = $request->isSecure();
        $port = $request->getPort();
        $host = $request->getHost();

        return response()->json([
            'port' => $port . ($request->is('games/socket_config2.json') ? '/websocket' : '/slots'),
            'listen_port' => $port,
            'host' => $host,
            'prefix' => $secure ? 'https://' : 'http://',
            'host_ws' => $host,
            'prefix_ws' => $secure ? 'wss://' : 'ws://',
            'ssl' => $secure,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie, Referer',
        ]);
    }

    public function operatorLogoInfo(Request $request): Response
    {
        $game = $this->licensedLocalGame($request, allowDefault: true);
        foreach (['gs2c/common/games-html5/operator_logos/logo_info.js',
            'common/games-html5/operator_logos/logo_info.js', 'operator_logos/logo_info.js'] as $path) {
            $providerFile = $this->gameFile($game, $path);
            if ($providerFile !== null) {
                return response()->file($providerFile, $this->privateJavascriptHeaders());
            }
        }

        $fallback = "(function(){'use strict';window.UHTLogotypeInfo=window.UHTLogotypeInfo||{};})();\n";

        return response($fallback, 200, $this->privateJavascriptHeaders());
    }

    public function gs2cLoader(Request $request, string $game): Response
    {
        $this->licensedLocalGame($request, $game, allowDefault: true);
        $directory = $request->is('games/*/gs2c/html5Game.html') ? 'gs2c/' : '';
        $file = $this->gameFile($game, $directory === '' ? 'index.html' : 'gs2c/html5Game.html');
        abort_if($file === null, 404);
        $html = file_get_contents($file);
        abort_if($html === false, 404);

        if ($this->gameFile($game, $directory . 'desktop/bootstrap.js') !== null
            && $this->gameFile($game, $directory . 'mobile/bootstrap.js') === null) {
            $anchor = '/if\s*\(\s*UHT_ALL\s*&&\s*!PLATFORM_APPENDED\s*\)\s*\{/';
            if (preg_match_all($anchor, $html) === 1) {
                $selectDesktop = 'if(UHT_DEVICE_TYPE.MOBILE||UHT_CONFIG.MINI_MODE){'
                    . 'UHT_DEVICE_TYPE.MOBILE=false;UHT_DEVICE_TYPE.DESKTOP=true;'
                    . 'UHT_CONFIG.MINI_MODE=false;Loader.SetExtraInfo();}';
                $html = preg_replace_callback($anchor, fn (array $match) => $selectDesktop . $match[0], $html, 1);
            }
        }

        return response($html)->withHeaders([
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'same-origin',
        ]);
    }

    public function gs2cCustomizations(Request $request, string $game): Response
    {
        $this->licensedLocalGame($request, $game, allowDefault: true);
        $directory = ($request->route('layout') === 'gs2c' ? 'gs2c/' : '') . $request->route('device');
        abort_if($this->gameFile($game, $directory . '/bootstrap.js') === null, 404);
        $file = $this->gameFile($game, $directory . '/customizations.info');
        $headers = ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff'];
        return $file === null ? response('', 200, $headers) : response()->file($file, $headers);
    }

    public function gs2cDevice(): Response
    {
        return response(
            'window.WURFL={is_mobile:!!(navigator.userAgentData?.mobile||/Android|iPhone|iPad|Mobile/i.test(navigator.userAgent))};',
            200,
            ['Content-Type' => 'application/javascript; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function unreadAnnouncements(Request $request)
    {
        $game = $this->licensedLocalGame($request, allowDefault: true);
        $this->requireGs2cFamily($game);

        return response()->json([
            'error' => 0,
            'announcements' => [],
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie, Referer',
        ]);
    }

    public function availableFreeRounds(Request $request)
    {
        $game = $this->licensedLocalGame($request, allowDefault: true);
        $this->requireGs2cFamily($game);

        return response()->json([
            'freeRounds' => [],
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie, Referer',
        ]);
    }

    private function licensedLocalGame(Request $request, ?string $game = null, bool $allowDefault = false): string
    {
        if (!$request->user()) {
            abort(401);
        }

        $game ??= $this->gameFromSameOriginReferer($request);
        if ($game === null || !is_dir(base_path('../games/' . $game))) {
            abort(404);
        }
        $requestDomain = strtolower(rtrim($request->getHost(), '.'));
        if (!hash_equals(LicenseService::licensedDomain(), $requestDomain)) {
            abort(403, 'The game host does not match the licensed domain.');
        }
        if (!LicenseService::canPlayGame($game)) {
            abort(403, 'An active game entitlement is required.');
        }
        $record = Game::where('name', $game)->where('shop_id', $request->user()->shop_id)->first();
        if ($allowDefault && $record && $record->source_type === 'default' && (int) $record->view === 1) {
            return $game;
        }
        if (!$record || $record->source_type !== LegacyCompatibilityService::SOURCE_TYPE) {
            abort(403, 'Register this operator-supplied game through Legacy Compatibility.');
        }
        try {
            (new LegacyCompatibilityService())->assertPlayable($record);
        } catch (\RuntimeException) {
            abort(403, 'Legacy Compatibility rejected this game.');
        }

        return $game;
    }

    private function requireGs2cFamily(string $game): void
    {
        if ($this->gameFile($game, 'gs2c/html5Game.html') === null
            && $this->gameFile($game, 'desktop/bootstrap.js') === null
            && !is_dir(base_path('../games/' . $game . '/gs2c'))) {
            abort(404);
        }
    }

    private function gameFile(string $game, string $relativePath): ?string
    {
        $directory = realpath(base_path('../games/' . $game));
        if ($directory === false) return null;
        $file = realpath($directory . DIRECTORY_SEPARATOR . $relativePath);
        return $file !== false && is_file($file)
            && str_starts_with($file, $directory . DIRECTORY_SEPARATOR) ? $file : null;
    }

    private function gameFromSameOriginReferer(Request $request): ?string
    {
        $referer = (string)$request->headers->get('referer', '');
        $host = parse_url($referer, PHP_URL_HOST);
        $path = parse_url($referer, PHP_URL_PATH);
        if (!is_string($host) || !is_string($path)
            || strcasecmp(rtrim($host, '.'), rtrim($request->getHost(), '.')) !== 0) {
            return null;
        }

        return preg_match('~/(?:game|games)/([A-Za-z0-9_]+)(?:/|$)~D', $path, $matches)
            ? $matches[1]
            : null;
    }

    private function privateJavascriptHeaders(): array
    {
        return [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Vary' => 'Cookie, Referer',
        ];
    }
}
