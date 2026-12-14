# Updating an existing Gaming Suite installation to 2.5

Use this guide for the 2.5 release candidate. Schedule a maintenance window. Keep the previous release available throughout testing.

## Before the update

- Verify PHP 8.5 or later for the site's web process, Artisan, scheduled tasks and queue workers. A newer CLI alone is insufficient. Check the new release's locked dependencies with Composer on the target runtime.
- Pause new game launches and allow active CEDAR rounds and commands to finish on the old engine. With your installation's table prefix, check for rows in `cedar_rounds` with status `active` or `pending`, and rows in `cedar_arcade_commands` with a null `result`. The migration requires both counts to be zero. Reconcile any remaining records against the wallet ledger before proceeding.
- Stop writes and workers. Take a consistent database backup and preserve the active release, environment, application key, storage, uploaded media, game assets and site-specific web-server configuration. Verify that the backup can be restored.

## Install and test

1. Stage the new core in a separate release directory. Copy the operator configuration and retain the existing application key. Make the site's persistent storage and installed game assets available there. Existing Drive game packs can be reused. Previously streamed CEDAR titles need local presentation files under `CedarGames/`.
2. Under `casino/`, run `composer install --no-dev --optimize-autoloader` with the new PHP version for a source checkout. For a build with dependencies included, use its supplied vendor directory. Run `composer check-platform-reqs --no-dev`.
3. Verify that `casino/resources/cedar/` is present. On Apache enable the supplied root rewrite rules. On nginx, translate those rules into the site's vhost. Protect private application paths, serve the CEDAR runtime and cover aliases, and route both `/games/socket_config.json` and `/games/socket_config2.json` through the app even when static copies exist. Validate nginx configuration before reload.
4. From the staged `casino/` directory, run `php artisan optimize:clear`, `php artisan migrate --force`, and `php artisan migrate:status`. Keep writes paused if any command fails. Point the site and its workers at the same verified release and compatible PHP runtime.
5. Using a test account, check login, a local game launch, a CEDAR settlement and replay, and wallet history. A retry should leave the balance unchanged. Verify operator-configured feeds and messaging if enabled. Resume workers, schedules and traffic after the checks pass.

The migrations add a zero-balance game bank for each shop that lacks one. Existing bank balances are preserved. Verify the shop bank and operator bankroll settings before allowing play.

When testing SugarRush, verify that a winning cluster uses the configured payout table and a cascade retains the nonwinning symbols. Test a second spin and check the wallet history before enabling the title for players.

## Scheduler changes

Review the [installation guide](INSTALL.md#scheduled-games-and-background-jobs) before resuming cron. The old daily SQL dump and permanent worker launch have been removed. Existing asynchronous installations should check their queue backend. Operators using legacy bulk tasks must explicitly enable them.

## Rollback

Stop writes and workers. Restore the previous release, matching PHP handler and web configuration, and restore the corresponding database snapshot before reopening the site. If any play occurred after cutover, preserve its ledger and reconcile those transactions before restoring an older snapshot.

## Fresh server after an incident

Build from a reviewed source snapshot. Start with a clean database or review data on an isolated copy before importing it. Review administrator accounts, sessions, job queues, settings and payment configuration. Keep forensic backups outside the web root.

Create the production environment on the new host. Use a dedicated database user and a unique database password for each installation. Rotate any session-signing, payment, SMTP and service credentials the old server could read. Configure `XTO_PAY_TOKEN` through the server environment and rebuild the Laravel configuration cache. Liteback shows whether the token is set and limits access to administrators.

For a restored database, reconcile unfinished CEDAR rounds and plan how to recover encrypted settings before replacing the Laravel application key. Invalidate sessions and rebuild cached configuration on the new host.

Keep payment or wallet infrastructure separate from Gaming Suite. Run PHP-FPM and scheduled jobs as an unprivileged application user. Have a deployment user own the code, dependencies and environment. Give the web user write access only to required runtime directories. Restrict access to the installer during setup and remove it before reopening traffic.

Exclude actual environments, access records, incident notes, old SQL dumps, backups and runtime logs from the upload. Use the prepack allowlist and check the exact archive. Before reopening, verify that the web server denies access to private files, player accounts cannot reach Liteback, and the demo can sign in and settle test rounds under the application user.
