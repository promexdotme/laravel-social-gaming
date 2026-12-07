<?php
declare(strict_types=1);

final class PromexCryptoPricesException extends RuntimeException
{
    public function __construct(public readonly int $httpStatus, public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}

function promexCryptoPricesFeed(?int $now = null): array
{
    $now ??= time();
    $directory = storage_path('app/feeds/crypto');
    $path = $directory . '/markets.json';
    $ttl = 3600; $staleTtl = 604800;
    $cached = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
    $cached = is_array($cached) && ($cached['success'] ?? false) === true ? $cached : null;
    $cachedAt = $cached ? strtotime((string) ($cached['cached_at'] ?? '')) : false;
    if ($cachedAt === false || ($cachedAt !== false && $cachedAt + $staleTtl < $now)) $cached = null;
    if ($cached !== null && (int) ($cached['fresh_until'] ?? 0) >= $now) return promexCryptoPricesPresent($cached, false, 'cache');

    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new PromexCryptoPricesException(503, 'crypto_cache_unavailable', 'The crypto cache is unavailable.');
    $lock = fopen($directory . '/markets.lock', 'c+');
    if (!is_resource($lock) || !flock($lock, LOCK_EX | LOCK_NB)) {
        if (is_resource($lock)) fclose($lock);
        if ($cached !== null) return promexCryptoPricesPresent($cached, true, 'stale_cache_refreshing');
        throw new PromexCryptoPricesException(503, 'crypto_refresh_busy', 'The crypto feed is being refreshed.');
    }
    try {
        $ch = curl_init('https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&order=market_cap_desc&per_page=250&page=1&price_change_percentage=1h,24h,7d');
        if ($ch === false) throw new RuntimeException('Unable to initialize provider request.');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_USERAGENT => 'PromexServiceHub/1.0']);
        try { $body = curl_exec($ch); $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE); } finally { unset($ch); }
        if (!is_string($body) || $status < 200 || $status >= 300 || strlen($body) > 5_000_000) throw new RuntimeException('Provider response unavailable.');
        $items = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items) || !array_is_list($items) || $items === []) throw new RuntimeException('Provider response is invalid.');
        $coins = [];
        foreach ($items as $item) {
            if (!is_array($item) || !is_string($item['id'] ?? null) || !is_string($item['symbol'] ?? null) || !is_numeric($item['current_price'] ?? null)) continue;
            $coins[] = ['id' => $item['id'], 'symbol' => strtoupper($item['symbol']), 'name' => (string) ($item['name'] ?? $item['symbol']), 'image' => is_string($item['image'] ?? null) ? $item['image'] : null, 'rank' => is_numeric($item['market_cap_rank'] ?? null) ? (int) $item['market_cap_rank'] : null, 'price_usd' => (float) $item['current_price'], 'market_cap_usd' => is_numeric($item['market_cap'] ?? null) ? (float) $item['market_cap'] : null, 'volume_24h_usd' => is_numeric($item['total_volume'] ?? null) ? (float) $item['total_volume'] : null, 'change_1h' => is_numeric($item['price_change_percentage_1h_in_currency'] ?? null) ? (float) $item['price_change_percentage_1h_in_currency'] : null, 'change_24h' => is_numeric($item['price_change_percentage_24h'] ?? null) ? (float) $item['price_change_percentage_24h'] : null, 'change_7d' => is_numeric($item['price_change_percentage_7d_in_currency'] ?? null) ? (float) $item['price_change_percentage_7d_in_currency'] : null, 'updated_at' => is_string($item['last_updated'] ?? null) ? $item['last_updated'] : null];
        }
        if ($coins === []) throw new RuntimeException('Provider returned no valid price records.');
        $payload = ['success' => true, 'feed' => 'markets', 'source' => 'promex_crypto_hub', 'cached_at' => gmdate('c', $now), 'fresh_until' => $now + $ttl, 'count' => count($coins), 'currency' => 'USD', 'attribution' => ['text' => 'Data provided by CoinGecko', 'url' => 'https://www.coingecko.com/en/api'], 'coins' => $coins];
        $tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp'; file_put_contents($tmp, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), LOCK_EX); @chmod($tmp, 0600); @rename($tmp, $path);
        return promexCryptoPricesPresent($payload, false, 'provider_refresh');
    } catch (Throwable $e) {
        error_log('[PromexHub] Crypto provider refresh failed: ' . get_class($e));
        if ($cached !== null) return promexCryptoPricesPresent($cached, true, 'stale_cache_provider_error');
        throw new PromexCryptoPricesException(503, 'crypto_provider_unavailable', 'The crypto feed is unavailable.');
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}

function promexCryptoPricesPresent(array $payload, bool $stale, string $cacheStatus): array { $payload['stale'] = $stale; $payload['cache_status'] = $cacheStatus; return $payload; }
