<?php
declare(strict_types=1);

final class PromexStockPricesException extends RuntimeException
{
    public function __construct(public readonly int $httpStatus, public readonly string $errorCode, string $message) { parent::__construct($message); }
}

function promexStockPricesFeed(?int $now = null): array
{
    $now ??= time();
    $epoch = gmdate('Y-m-d H:00:00', $now);
    $directory = storage_path('app/feeds/stocks');
    $path = $directory . '/markets-' . gmdate('YmdH', $now) . '.json';
    $latestPath = $directory . '/markets.json';
    $cached = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
    if (is_array($cached) && ($cached['success'] ?? false) === true) return promexStockPricesPresent($cached, false, 'hourly_cache');
    $stale = is_file($latestPath) ? json_decode((string) file_get_contents($latestPath), true) : null;
    $stale = is_array($stale) && ($stale['success'] ?? false) === true ? $stale : null;
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new PromexStockPricesException(503, 'stock_cache_unavailable', 'The stock cache is unavailable.');
    $lock = fopen($directory . '/markets.lock', 'c+');
    if (!is_resource($lock) || !flock($lock, LOCK_EX | LOCK_NB)) {
        if (is_resource($lock)) fclose($lock);
        if ($stale !== null) return promexStockPricesPresent($stale, true, 'stale_cache_refreshing');
        throw new PromexStockPricesException(503, 'stock_refresh_busy', 'The stock feed is being refreshed.');
    }
    try {
        // Re-check after lock acquisition so simultaneous scheduled jobs share one source call.
        $cached = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (is_array($cached) && ($cached['success'] ?? false) === true) return promexStockPricesPresent($cached, false, 'hourly_cache');
        $stocks = promexStockYahooQuotes(promexStockSymbols());
        if ($stocks === []) throw new RuntimeException('Yahoo returned no valid stock prices.');
        $payload = ['success' => true, 'feed' => 'markets', 'source' => 'yahoo_chart', 'epoch' => $epoch, 'cached_at' => gmdate('c', $now), 'fresh_until' => strtotime('+1 hour', $now), 'count' => count($stocks), 'currency' => 'USD', 'attribution' => ['text' => 'Yahoo Finance market data', 'url' => 'https://finance.yahoo.com/'], 'stocks' => $stocks];
        foreach ([$path, $latestPath] as $target) { $tmp = $target . '.' . bin2hex(random_bytes(6)) . '.tmp'; file_put_contents($tmp, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), LOCK_EX); @chmod($tmp, 0600); @rename($tmp, $target); }
        promexStockPruneCache($directory, $now - 172800); // two days of source epochs; settled rows retain their own immutable evidence.
        return promexStockPricesPresent($payload, false, 'provider_refresh');
    } catch (Throwable $e) {
        error_log('[PromexHub] Stock provider refresh failed: ' . get_class($e));
        if ($stale !== null) return promexStockPricesPresent($stale, true, 'stale_cache_provider_error');
        throw new PromexStockPricesException(503, 'stock_provider_unavailable', 'The stock feed is unavailable.');
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}

function promexStockSymbols(): array
{
    $configured = getenv('STOCK_YAHOO_SYMBOLS') ?: '';
    $symbols = $configured !== '' ? preg_split('/\s*,\s*/', $configured) : explode(',', 'AAPL,MSFT,NVDA,AMZN,GOOGL,GOOG,META,TSLA,AVGO,BRK-B,GOOGL,LLY,JPM,V,MA,UNH,XOM,COST,JNJ,HD,PG,NFLX,ORCL,ABBV,BAC,CRM,KO,AMD,PEP,TMUS,MRK,ADBE,WMT,CSCO,LIN,TMO,ACN,MCD,ABT,DIS,INTC,IBM,QCOM,GE,CAT,UBER,AMAT,TXN,ISRG,SPY,QQQ');
    $symbols = array_values(array_unique(array_filter(array_map(static fn($symbol) => strtoupper(trim((string) $symbol)), $symbols), static fn($symbol) => preg_match('/^[A-Z0-9.-]{1,15}$/', $symbol) === 1)));
    return array_slice($symbols, 0, 100);
}

function promexStockYahooQuotes(array $symbols): array
{
    $multi = curl_multi_init(); $handles = [];
    foreach ($symbols as $symbol) {
        $handle = curl_init('https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($symbol) . '?interval=1h&range=5d&includePrePost=false');
        if ($handle === false) continue;
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_USERAGENT => 'PromexServiceHub/1.0']);
        curl_multi_add_handle($multi, $handle); $handles[$symbol] = $handle;
    }
    do { $state = curl_multi_exec($multi, $running); if ($running) curl_multi_select($multi, 1.0); } while ($running && $state === CURLM_OK);
    $stocks = [];
    foreach ($handles as $symbol => $handle) {
        $body = curl_multi_getcontent($handle); $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE); curl_multi_remove_handle($multi, $handle); curl_close($handle);
        if ($status < 200 || $status >= 300 || !is_string($body) || strlen($body) > 1_000_000) continue;
        try { $result = json_decode($body, true, 512, JSON_THROW_ON_ERROR)['chart']['result'][0] ?? null; } catch (Throwable) { $result = null; }
        $meta = is_array($result) ? ($result['meta'] ?? null) : null;
        $price = is_array($meta) ? ($meta['regularMarketPrice'] ?? null) : null;
        if (!is_numeric($price) || (float) $price <= 0) continue;
        $time = isset($meta['regularMarketTime']) && is_numeric($meta['regularMarketTime']) ? gmdate('c', (int) $meta['regularMarketTime']) : null;
        $stocks[] = ['id' => $symbol, 'symbol' => $symbol, 'name' => (string) ($meta['longName'] ?? $meta['shortName'] ?? $symbol), 'price_usd' => (float) $price, 'change_percent' => isset($meta['regularMarketChangePercent']) && is_numeric($meta['regularMarketChangePercent']) ? (float) $meta['regularMarketChangePercent'] : null, 'market_time' => $time, 'exchange' => (string) ($meta['fullExchangeName'] ?? $meta['exchangeName'] ?? ''), 'market_state' => (string) ($meta['marketState'] ?? '')];
    }
    curl_multi_close($multi); return $stocks;
}

function promexStockPruneCache(string $directory, int $olderThan): void { foreach (glob($directory . '/markets-*.json') ?: [] as $file) if (@filemtime($file) !== false && filemtime($file) < $olderThan) @unlink($file); }
function promexStockPricesPresent(array $payload, bool $stale, string $cacheStatus): array { $payload['stale'] = $stale; $payload['cache_status'] = $cacheStatus; return $payload; }
