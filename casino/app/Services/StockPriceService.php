<?php

namespace VanguardLTE\Services;

class StockPriceService
{
    public function markets(): array
    {
        require_once dirname(__DIR__, 2) . '/resources/feeds/stock_prices.php';
        try {
            return \promexStockPricesFeed();
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Stock prices are currently unavailable.', 'stocks' => []];
        }
    }
}
