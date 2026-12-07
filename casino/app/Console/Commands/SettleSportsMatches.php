<?php

namespace VanguardLTE\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use VanguardLTE\SportsBet;
use VanguardLTE\SportsMatch;
use VanguardLTE\User;

class SettleSportsMatches extends Command
{
    protected $signature = 'sports:settle-matches';
    protected $description = 'Settle sports wagers with recorded final results';

    public function handle(): int
    {
        $count = 0;
        foreach (SportsBet::where('status', 'pending')->lazyById() as $bet) {
            $legs = $bet->legs_json['legs'] ?? $bet->legs_json;
            if (!is_array($legs) || !$legs) {
                continue;
            }

            $won = true;
            foreach ($legs as $leg) {
                $selection = $leg['selection'] ?? null;
                if (empty($leg['match_id']) || !in_array($selection, ['home', 'away', 'draw'], true)) {
                    continue 2;
                }
                $winner = SportsMatch::where('match_id', $leg['match_id'])
                    ->where('status', 'completed')->value('winner');
                if (!in_array($winner, ['home', 'away', 'draw'], true)) {
                    continue 2;
                }
                $won = $won && $winner === $selection;
            }

            $count += DB::transaction(static function () use ($bet, $won): int {
                $user = User::whereKey($bet->user_id);
                if ($won && !$user->exists()) {
                    return 0;
                }
                $payout = $won ? $bet->potential_win : 0;
                $updated = SportsBet::whereKey($bet->id)->where('status', 'pending')
                    ->update(['status' => $won ? 'won' : 'lost', 'payout_amount' => $payout]);
                if ($won && $updated) {
                    if (!$user->increment('balance', $payout)) {
                        throw new \RuntimeException('Unable to credit settled sports wager.');
                    }
                }
                return $updated;
            }, 3);
        }

        settings()->set('last_sports_settlement_at', now()->toDateTimeString());
        settings()->set('last_sports_settlement_bets', $count);
        settings()->save();
        $this->info("Sports wagers settled: {$count}.");
        return 0;
    }
}
