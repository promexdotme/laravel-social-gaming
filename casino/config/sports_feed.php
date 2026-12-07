<?php

return [
    'provider' => 'the_odds_api',
    'base_url' => 'https://api.the-odds-api.com/v4',
    'api_key' => env('THE_ODDS_API_KEY', env('ODDS_API_KEY', '')),
    'sports' => ['soccer_uefa_champs_league','soccer_epl','soccer_spain_la_liga','basketball_nba','mma_mixed_martial_arts'],
    'regions' => 'eu', 'markets' => 'h2h', 'odds_format' => 'decimal',
    'odds_ttl' => 86400, 'scores_ttl' => 86400, 'stale_ttl' => 604800, 'lock_ttl' => 90,
    'monthly_budget' => 450, 'timeout' => 12, 'cache_directory' => storage_path('app/feeds/sports'),
];
