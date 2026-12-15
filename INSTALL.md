# Install PROMEX Gaming Suite 2.5.2

For nginx installations, configure the provider loader and customization routes in the [update guide](UPDATE.md#legacy-browser-loaders-on-nginx) before testing separately supplied legacy games.

## Requirements

- PHP 8.5 or later compatible with the locked dependencies, including PDO MySQL,
  cURL, OpenSSL, mbstring, XML/DOM, ZIP, BCMath and Composer-required extensions.
- MySQL or MariaDB and a fresh, empty database.
- HTTPS; Apache 2.4 with mod_rewrite and AllowOverride enabled for supplied routing.
- Writable installer configuration and Laravel storage/bootstrap cache directories.

Before upgrading an existing installation, switch both the web runtime and the CLI used for managed updates to PHP 8.5 or later and verify their extensions.

PHP constraints do not certify every future PHP release. Website PHP and CLI PHP
must satisfy dependencies for managed updates. CLI readiness is advisory during
installation; manual updates remain possible without it.

## Complete installation prepack

1. Extract the approved prepack into a fresh site directory. It includes vendor
   dependencies and sanitized install.sql. No Composer command is required.
2. Configure HTTPS and point Apache at the extracted root. Enable the supplied
   .htaccess protections before exposing the installer.
3. Open `/install`, enter the empty database connection and complete the checks.
4. Installation requires no license key.
5. Sign in as admin with the password you chose during installation. Complete installer
   cleanup; resolve permission errors and retry cleanup before going public.
6. Configure branding, delivery, providers and authorized games.

Keep APP_ENV=production and APP_DEBUG=false. Configure your own provider credentials before enabling live feeds or OTP delivery.

Nginx does not read .htaccess. Its configuration must reproduce the root routing
and asset layout and deny internal application directories, SQL, archives,
environment files, storage, keys and tools. Do not expose the repository root
with a generic unrestricted PHP handler.

## GitHub source checkout

GitHub source ZIPs and Git clones are not dependency-bundled prepacks. Developers
install dependencies before using the same fresh-database installer:

```sh
git clone https://github.com/promexdotme/laravel-social-gaming.git
cd laravel-social-gaming/casino
composer install --no-dev --optimize-autoloader
```

Keep platform checks enabled. Root install.sql is a curated public template, not
a production backup. Do not substitute `migrate --seed` for the installer: generic
seeders do not reproduce the curated baseline.

## Game folders and existing sites

Install game files on the operator's server and preserve their original paths.
The Apache rules in the repository route historical socket configuration URLs
and CEDAR runtime asset URLs locally. Nginx operators must reproduce those
mappings. Keep PHP sources, server seeds, and application storage private.

Before upgrading an existing site, stop new play, finish or reconcile outstanding
CEDAR rounds on the old version, and back up the database and files. Then install
the new core and run its migrations. Previously settled rounds remain in the
operator database. Verify web and CLI PHP versions before bringing play online.

## Scheduled games and background jobs

For timed draws, round settlement and configured sports feeds, add one cron entry under the site's application user. Replace both paths with the actual PHP 8.5+ CLI binary and the installed suite directory.

```cron
* * * * * /absolute/path/to/php /absolute/path/to/suite/casino/artisan schedule:run
```

Run `php artisan schedule:list` from `casino/` to inspect the schedule. New installations process queue jobs inline. Existing database queues drain in bounded runs. If you selected another asynchronous backend such as Redis, run a supervised queue worker for that backend.

Legacy shop provisioning and deletion, catalog removal, bulk SMS, bank adjustments and legacy housekeeping require an explicit `LEGACY_OPERATOR_JOBS=true` in the environment. Leave it off for a standard installation. Schedule database backups with your hosting provider. The configured sports feed imports final scores for supported fixtures. Sports wagers stay pending until each match has a recorded final result.
