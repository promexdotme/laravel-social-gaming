# Upgrading to Gaming Suite 2.5

Use the same PHP 8.5 or later runtime for web requests, scheduled jobs and Artisan. Test the upgrade on a copy of the installation first.

1. Pause new game launches. Finish or reconcile outstanding CEDAR rounds and arcade commands on the existing installation. Round secrets held by the previous service cannot be reconstructed locally.
2. Stop application writes and workers. Save a restorable database backup and copies of the old code, configuration, uploads and installed game assets.
3. Install the new core and its locked Composer dependencies. Preserve the existing application key, operator configuration and game folders. Confirm that the new core includes `casino/resources/cedar/` and that the web server applies the supplied rewrite rules.
4. From `casino/`, run `php artisan migrate --force` and `php artisan optimize:clear`. Configure operator credentials for external feeds and messaging where used.
5. Verify login, game launch, wallet settlement and replay on the test installation before reopening play. Games that previously streamed presentation files need their browser assets installed locally.

If recovery is required, stop writes and restore the matching database, core and configuration together.
