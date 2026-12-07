<?php
declare(strict_types=1);

final class PromexSportsException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly string $errorCode,
        string $message
    ) {
        parent::__construct($message);
    }
}

final class PromexSportsApi
{
    private $fetcher;
    private $lockHandle = null;

    public function __construct(
        private readonly array $config,
        private readonly ?object $redis = null,
        ?callable $fetcher = null
    ) {
        $this->fetcher = $fetcher ?? [$this, 'requestProvider'];
    }

    public function feed(string $kind, ?int $now = null): array
    {
        if (!in_array($kind, ['odds', 'scores'], true)) {
            throw new InvalidArgumentException('Unsupported sports feed.');
        }
        $now ??= time();
        $cached = $this->readCache($kind);
        if ($cached !== null) {
            $cachedAt = strtotime((string) ($cached['cached_at'] ?? ''));
            if ($cachedAt === false || $cachedAt + (int) $this->config['stale_ttl'] < $now) {
                $cached = null;
            }
        }
        if ($cached !== null && (int) ($cached['fresh_until'] ?? 0) >= $now) {
            return $this->present($cached, false, 'cache');
        }
        if (!$this->acquireLock($kind)) {
            if ($cached !== null) {
                return $this->present($cached, true, 'stale_cache_refreshing');
            }
            throw new PromexSportsException(503, 'sports_refresh_busy', 'The sports feed is being refreshed.');
        }

        try {
            $costPerSport = $kind === 'scores' ? 2 : max(1,
                count(explode(',', (string) $this->config['regions']))
                * count(explode(',', (string) $this->config['markets']))
            );
            $expectedCost = $costPerSport * count($this->config['sports']);
            if (!$this->quotaAllows($expectedCost, $now)) {
                if ($cached !== null) {
                    return $this->present($cached, true, 'stale_cache_quota_guard');
                }
                throw new PromexSportsException(503, 'sports_quota_reserved', 'The upstream sports quota reserve has been reached.');
            }

            $items = [];
            $quota = null;
            foreach ($this->config['sports'] as $sport) {
                $result = ($this->fetcher)($kind, $sport, $this->config);
                if (!is_array($result) || !is_array($result['items'] ?? null)) {
                    throw new RuntimeException('The sports provider returned an invalid normalized response.');
                }
                foreach ($result['items'] as $item) {
                    if (is_array($item)) {
                        $items[] = $item;
                    }
                }
                if (is_array($result['quota'] ?? null)) {
                    $quota = $result['quota'];
                }
                $this->recordQuota(
                    (int) ($result['quota']['last'] ?? $costPerSport),
                    is_int($result['quota']['used'] ?? null) ? $result['quota']['used'] : null,
                    $now
                );
            }

            $ttl = (int) $this->config[$kind . '_ttl'];
            $payload = [
                'success' => true,
                'feed' => $kind,
                'source' => 'promex_sports_hub',
                'provider' => (string) $this->config['provider'],
                'cached_at' => gmdate('c', $now),
                'fresh_until' => $now + $ttl,
                'count' => count($items),
                $kind === 'odds' ? 'fixtures' : 'games' => $items,
                'provider_quota' => $quota,
            ];
            $this->writeCache($kind, $payload);
            return $this->present($payload, false, 'provider_refresh');
        } catch (PromexSportsException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('[PromexHub] Sports provider refresh failed: ' . get_class($e));
            if ($cached !== null) {
                return $this->present($cached, true, 'stale_cache_provider_error');
            }
            throw new PromexSportsException(503, 'sports_provider_unavailable', 'The upstream sports feed is unavailable.');
        } finally {
            $this->releaseLock($kind);
        }
    }

    private function requestProvider(string $kind, string $sport, array $config): array
    {
        if (strlen((string) $config['api_key']) < 16) {
            throw new PromexSportsException(503, 'sports_provider_not_configured', 'The sports provider is not configured.');
        }
        $path = '/sports/' . rawurlencode($sport) . '/' . ($kind === 'odds' ? 'odds/' : 'scores/');
        $query = ['apiKey' => $config['api_key'], 'dateFormat' => 'iso'];
        if ($kind === 'odds') {
            $query += [
                'regions' => $config['regions'],
                'markets' => $config['markets'],
                'oddsFormat' => $config['odds_format'],
            ];
        } else {
            $query['daysFrom'] = '3';
        }
        $url = $config['base_url'] . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $headers = [];
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize the sports provider request.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(5, (int) $config['timeout']),
            CURLOPT_TIMEOUT => (int) $config['timeout'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'PromexServiceHub/1.0',
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $length;
            },
        ]);
        try {
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if (!is_string($body) || $status < 200 || $status >= 300 || strlen($body) > 10_000_000) {
                throw new RuntimeException('The sports provider rejected or exceeded the response limit.');
            }
        } finally {
            curl_close($ch);
        }
        $items = json_decode($body, true, 128, JSON_THROW_ON_ERROR);
        if (!is_array($items) || !array_is_list($items)) {
            throw new RuntimeException('The sports provider response is not a JSON list.');
        }
        return [
            'items' => $items,
            'quota' => [
                'remaining' => $this->headerInt($headers, 'x-requests-remaining'),
                'used' => $this->headerInt($headers, 'x-requests-used'),
                'last' => $this->headerInt($headers, 'x-requests-last'),
            ],
        ];
    }

    private function headerInt(array $headers, string $name): ?int
    {
        $value = $headers[$name] ?? null;
        return is_string($value) && preg_match('/^[0-9]+$/D', $value) ? (int) $value : null;
    }

    private function present(array $payload, bool $stale, string $cacheStatus): array
    {
        $payload['stale'] = $stale;
        $payload['cache_status'] = $cacheStatus;
        return $payload;
    }

    private function cacheKey(string $kind): string
    {
        return 'service_hub:sports:' . $kind . ':v2:' . hash('sha256', implode('|', [
            implode(',', $this->config['sports']), $this->config['regions'], $this->config['markets'], $this->config['odds_format'],
        ]));
    }

    private function cachePath(string $kind): string
    {
        return rtrim((string) $this->config['cache_directory'], '/\\') . '/' . $kind . '.json';
    }

    private function readCache(string $kind): ?array
    {
        $raw = null;
        if ($this->redis !== null) {
            try {
                $value = $this->redis->get($this->cacheKey($kind));
                $raw = is_string($value) ? $value : null;
            } catch (Throwable) {
                $raw = null;
            }
        }
        if ($raw === null && is_file($this->cachePath($kind))) {
            $raw = file_get_contents($this->cachePath($kind)) ?: null;
        }
        if (!is_string($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) && ($decoded['success'] ?? false) === true ? $decoded : null;
    }

    private function writeCache(string $kind, array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if ($this->redis !== null) {
            try {
                $this->redis->setex($this->cacheKey($kind), (int) $this->config['stale_ttl'], $json);
            } catch (Throwable) {
            }
        }
        $directory = dirname($this->cachePath($kind));
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return;
        }
        $temporary = $this->cachePath($kind) . '.' . bin2hex(random_bytes(6)) . '.tmp';
        try {
            if (file_put_contents($temporary, $json, LOCK_EX) !== false) {
                @chmod($temporary, 0600);
                @rename($temporary, $this->cachePath($kind));
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function acquireLock(string $kind): bool
    {
        if ($this->redis !== null) {
            try {
                return (bool) $this->redis->set($this->cacheKey($kind) . ':lock', bin2hex(random_bytes(8)), ['nx', 'ex' => (int) $this->config['lock_ttl']]);
            } catch (Throwable) {
            }
        }
        $directory = (string) $this->config['cache_directory'];
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return false;
        }
        $this->lockHandle = fopen($directory . '/' . $kind . '.lock', 'c+');
        return is_resource($this->lockHandle) && flock($this->lockHandle, LOCK_EX | LOCK_NB);
    }

    private function releaseLock(string $kind): void
    {
        if ($this->redis !== null) {
            try {
                $this->redis->del($this->cacheKey($kind) . ':lock');
            } catch (Throwable) {
            }
        }
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
        }
    }

    private function quotaPath(int $now): string
    {
        return rtrim((string) $this->config['cache_directory'], '/\\') . '/quota-' . gmdate('Ym', $now) . '.json';
    }

    private function quotaUsed(int $now): int
    {
        $key = 'service_hub:sports:quota:' . gmdate('Ym', $now);
        if ($this->redis !== null) {
            try {
                $value = $this->redis->get($key);
                if (is_string($value) && preg_match('/^[0-9]+$/D', $value)) {
                    return (int) $value;
                }
            } catch (Throwable) {
            }
        }
        $path = $this->quotaPath($now);
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        return is_array($data) ? max(0, (int) ($data['used'] ?? 0)) : 0;
    }

    private function quotaAllows(int $expectedCost, int $now): bool
    {
        return $this->quotaUsed($now) + $expectedCost <= (int) $this->config['monthly_budget'];
    }

    private function recordQuota(int $cost, ?int $providerUsed, int $now): void
    {
        $cost = max(1, $cost);
        $key = 'service_hub:sports:quota:' . gmdate('Ym', $now);
        $used = max($this->quotaUsed($now) + $cost, $providerUsed ?? 0);
        if ($this->redis !== null) {
            try {
                $this->redis->set($key, (string) $used);
                $this->redis->expire($key, 40 * 86400);
            } catch (Throwable) {
            }
        }
        $directory = (string) $this->config['cache_directory'];
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return;
        }
        $path = $this->quotaPath($now);
        file_put_contents($path, json_encode(['used' => $used, 'updated_at' => gmdate('c', $now)]), LOCK_EX);
        @chmod($path, 0600);
    }
}
