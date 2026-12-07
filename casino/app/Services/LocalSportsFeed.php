<?php

namespace VanguardLTE\Services;

class LocalSportsFeed
{
    public static function fixtures(): array
    {
        return self::feed('odds')['fixtures'];
    }

    public static function scores(): array
    {
        return self::feed('scores')['games'];
    }

    private static function feed(string $kind): array
    {
        require_once dirname(__DIR__, 2) . '/resources/feeds/SportsApi.php';
        $config = config('sports_feed');
        $config['api_key'] = settings('odds_api_key') ?: $config['api_key'];
        if (!$config['api_key']) throw new \RuntimeException('Configure your Odds API key in System & API Keys.');
        return (new \PromexSportsApi($config))->feed($kind);
    }
}
