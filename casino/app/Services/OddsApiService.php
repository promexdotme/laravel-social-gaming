<?php

namespace VanguardLTE\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use VanguardLTE\SportsMatch;

class OddsApiService
{
    protected $apiKey;
    protected $region = 'eu';
    protected $baseUrl = 'https://api.the-odds-api.com/v4/sports';

    public function __construct()
    {
        $cfgKey = function_exists('settings') ? settings('odds_api_key', '') : '';
        $this->apiKey = !empty($cfgKey) ? $cfgKey : env('THE_ODDS_API_KEY', env('ODDS_API_KEY', ''));
        $this->region = function_exists('settings') ? settings('odds_api_region', 'eu') : 'eu';
    }

    /**
     * Fetch upcoming pre-match fixtures for key sports
     */
    public function syncUpcomingFixtures(): array
    {
        $sportsToSync = [
            'soccer_uefa_champs_league' => 'UEFA Champions League',
            'soccer_epl' => 'English Premier League',
            'soccer_spain_la_liga' => 'La Liga',
            'basketball_nba' => 'NBA Basketball',
            'mma_mixed_martial_arts' => 'UFC / MMA'
        ];

        $totalSynced = 0;
        $provider = function_exists('settings')
            ? settings('sportsbook_api_provider', 'promex')
            : 'promex';
        if ($provider === 'promex') {
            try {
                foreach (LocalSportsFeed::fixtures() as $fixture) {
                    $this->saveFixture($fixture, $fixture['sport_key'] ?? 'soccer_epl', $fixture['sport_title'] ?? 'Live Match');
                    ++$totalSynced;
                }
                if (!$totalSynced) return $this->failedResult('The odds provider returned no fixtures.');
                settings(['sports_last_sync' => now()->toDateTimeString()]);
                return ['success' => true, 'synced_count' => $totalSynced, 'synced_at' => now()->toDateTimeString(), 'provider' => 'promex'];
            } catch (\Throwable $e) {
                Log::warning("[Sportsbook Hub] Central cache unavailable: " . $e->getMessage());
                return $this->failedResult('The PROMEX Sports API is temporarily unavailable.');
            }
        }

        if (empty($this->apiKey)) {
            return $this->failedResult('Configure your Odds API key.');
        }

        // 2. Direct Upstream API (The Odds API)
        foreach ($sportsToSync as $sportKey => $sportTitle) {
            try {
                if (!empty($this->apiKey)) {
                    $response = Http::timeout(8)->get("{$this->baseUrl}/{$sportKey}/odds/", [
                        'apiKey' => $this->apiKey,
                        'regions' => $this->region,
                        'markets' => 'h2h',
                        'oddsFormat' => 'decimal'
                    ]);

                    if ($response->successful()) {
                        $fixtures = $response->json();
                        foreach ($fixtures as $fix) {
                            $this->saveFixture($fix, $sportKey, $sportTitle);
                            $totalSynced++;
                        }
                        continue;
                    }
                }

                Log::warning("Odds fetch failed for {$sportKey}.");
            } catch (\Exception $e) {
                Log::error("[The Odds API Exception] {$e->getMessage()}");

            }
        }

        if ($totalSynced === 0) {
            return $this->failedResult('The odds provider returned no fixtures.');
        }

        if (function_exists('settings')) {
            settings()->set('last_odds_sync_at', now()->toDateTimeString());
            settings()->set('last_odds_sync_count', $totalSynced);
            settings()->save();
        }

        return [
            'success' => true,
            'synced_count' => $totalSynced,
            'synced_at' => now()->toDateTimeString()
        ];
    }

    protected function failedResult(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'synced_count' => 0,
            'synced_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Save/Update a single match fixture
     */
    protected function saveFixture(array $fix, string $sportKey, string $sportTitle)
    {
        $matchId = $fix['id'] ?? null;
        if (!$matchId) return;

        $homeTeam = $fix['home_team'] ?? 'Home Team';
        $awayTeam = $fix['away_team'] ?? 'Away Team';
        $startTime = $fix['commence_time'] ?? now()->addHours(2)->toIso8601String();

        $oddsHome = 1.90;
        $oddsDraw = 3.20;
        $oddsAway = 1.90;

        // Parse odds from first available bookmaker (e.g. bet365, williamhill)
        if (!empty($fix['bookmakers'])) {
            $bm = $fix['bookmakers'][0];
            if (!empty($bm['markets'])) {
                foreach ($bm['markets'] as $mkt) {
                    if ($mkt['key'] === 'h2h') {
                        foreach ($mkt['outcomes'] as $out) {
                            if ($out['name'] === $homeTeam) $oddsHome = (float)$out['price'];
                            elseif ($out['name'] === $awayTeam) $oddsAway = (float)$out['price'];
                            elseif (strtolower($out['name']) === 'draw') $oddsDraw = (float)$out['price'];
                        }
                    }
                }
            }
        }

        SportsMatch::updateOrCreate(
            ['match_id' => $matchId],
            [
                'sport_key' => $sportKey,
                'sport_title' => $sportTitle,
                'home_team' => $homeTeam,
                'away_team' => $awayTeam,
                'start_time' => \Carbon\Carbon::parse($startTime)->setTimezone('UTC'),
                'odds_home' => $oddsHome,
                'odds_draw' => str_contains($sportKey, 'soccer') ? $oddsDraw : null,
                'odds_away' => $oddsAway,
            ]
        );
    }
}
