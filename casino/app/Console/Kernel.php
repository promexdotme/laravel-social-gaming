<?php 

namespace VanguardLTE\Console
{
    class Kernel extends \Illuminate\Foundation\Console\Kernel
    {
        protected $commands = [
            Commands\SettleCedarCrash::class,
            Commands\ProcessCryptoRounds::class,
            Commands\ProcessStockRounds::class,
            Commands\Sports\SyncLeagues::class,
            Commands\Sports\SyncGames::class,
            Commands\Sports\SyncOdds::class,
            Commands\Sports\SyncOddsInPlay::class,
            Commands\Sports\GamesOpen::class,
            Commands\Sports\EventsCleanup::class,
            Commands\Sports\ResetSports::class,
            Commands\Sports\SyncUpcoming::class,
            Commands\Sports\SyncAll::class,
            Commands\InjectMockWebSocket::class,
            Commands\DrawLotto::class,
            Commands\SyncSportsFixtures::class,
            Commands\SettleSportsBets::class,
            Commands\SyncSportsOdds::class,
            Commands\SettleSportsMatches::class,
        ];

        protected function schedule(\Illuminate\Console\Scheduling\Schedule $schedule)
        {
            $schedule->command('cedar:settle-crash')->everyMinute()->withoutOverlapping();
            if (config('queue.default') === 'database') {
                $schedule->command('queue:work database --stop-when-empty --max-time=45')
                    ->everyMinute()->withoutOverlapping();
            }

            $schedule->call(new Schedules\Securities(45))->everyFiveMinutes();
            $schedule->call(new Schedules\HierarchyUsersCache(45))->everyFiveMinutes();
            $schedule->call(new Schedules\HotGamesCache(45))->everyThreeHours();
            $schedule->call(new Schedules\EveryMinuteCleanUp(45))->everyMinute();

            if (config('app.legacy_operator_jobs')) {
                $schedule->call(new Schedules\SMSBonuses(45))->everyMinute();
                $schedule->call(new Schedules\ShopCreates(45))->everyMinute();
                $schedule->call(new Schedules\ShopDeletes(45))->everyMinute();
                $schedule->call(new Schedules\Synchronization(45))->everyMinute();
                $schedule->call(new Schedules\QuickShops(45))->everyMinute();
                $schedule->call(new Schedules\BankDecrease(45))->everyThreeHours();
                $schedule->call(new Schedules\Notifications(45))->everyMinute();
                $schedule->call(new Schedules\ClearLogs(45))->everyMinute();
                $schedule->call(new Schedules\GameEvents(45))->everyFiveMinutes();
                $schedule->call(new Schedules\RemoveGamesWithoutFolder(45))->everyMinute();
                $schedule->call(new Schedules\SMSMailings(45))->everyMinute();
                $schedule->call(new Schedules\EveryFiveMinutesCleanUp(45))->everyFiveMinutes();
            }

            $hasSportsFeed = static fn () => trim((string) settings('odds_api_key')) !== ''
                || trim((string) config('sports_feed.api_key')) !== '';

            // Sportsbook scheduling tasks
            $schedule->command('sports:sync:odds-inplay')->everyMinute()->withoutOverlapping()->when($hasSportsFeed);
            $schedule->command('sports:games:open')->everyMinute();
            $schedule->command('sports:sync:odds')->everyFiveMinutes()->when($hasSportsFeed);
            $schedule->command('sports:events:cleanup')->hourly();
            $schedule->command('sports:sync:games')->hourly()->when($hasSportsFeed);
            $schedule->command('sports:sync:leagues')->daily()->when($hasSportsFeed);
            $schedule->command('sports:sync:upcoming')->daily()->when($hasSportsFeed);
            $schedule->command('sports:sync-odds')->everyThirtyMinutes()->when($hasSportsFeed);
            $schedule->command('sports:settle-matches')->everyFiveMinutes()->withoutOverlapping();

            // Each round carries its own hourly/daily UTC time; settle only due event IDs.
            $schedule->command('casino:draw-lotto')->everyMinute()->withoutOverlapping();
            $schedule->command('crypto:process-rounds')->everyMinute()->withoutOverlapping();
            $schedule->command('stocks:process-rounds')->everyMinute()->withoutOverlapping();
        }

        protected function commands()
        {
            require(base_path('routes/console.php'));
        }
    }
}
