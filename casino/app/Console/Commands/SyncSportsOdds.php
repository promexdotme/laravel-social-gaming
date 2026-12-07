<?php

namespace VanguardLTE\Console\Commands;

use Illuminate\Console\Command;
use VanguardLTE\Services\OddsApiService;
use VanguardLTE\Services\LocalSportsFeed;
use VanguardLTE\SportsMatch;

class SyncSportsOdds extends Command
{
    protected $signature = 'sports:sync-odds {--force : Force sync regardless of timing}';
    protected $description = 'Import pre-match fixtures, odds and final scores into Battle Odds';

    public function handle(OddsApiService $oddsApi)
    {
        $this->info('Starting PRE-MATCH sports odds import...');
        $result = $oddsApi->syncUpcomingFixtures();
        if (SportsMatch::where('status', 'upcoming')->where('start_time', '<', now())->exists()) {
            foreach (LocalSportsFeed::scores() as $game) {
                if (($game['completed'] ?? false) !== true || empty($game['id']) || empty($game['scores'])) {
                    continue;
                }
                $scores = array_column($game['scores'], 'score', 'name');
                $home = filter_var($scores[$game['home_team'] ?? ''] ?? null, FILTER_VALIDATE_INT);
                $away = filter_var($scores[$game['away_team'] ?? ''] ?? null, FILTER_VALIDATE_INT);
                if ($home === false || $away === false || $home < 0 || $away < 0) {
                    continue;
                }
                SportsMatch::where('match_id', $game['id'])->where('status', 'upcoming')->update([
                    'home_score' => $home,
                    'away_score' => $away,
                    'winner' => match ($home <=> $away) { 1 => 'home', -1 => 'away', 0 => 'draw' },
                    'status' => 'completed',
                ]);
            }
        }
        if (!$result['success']) {
            $this->warn($result['message']);
            return 1;
        }
        $this->info("Sportsbook Sync Complete! Fixtures updated: {$result['synced_count']} at {$result['synced_at']}");
        return 0;
    }
}
