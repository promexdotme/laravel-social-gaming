<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$installer = file_get_contents(__DIR__ . '/../../../install.php');
if (!is_string($installer)) {
    throw new RuntimeException('Installer source is unavailable.');
}

$checks = [
    'requires PHP 8.5 for Laravel 13' => str_contains($installer, "version_compare(PHP_VERSION, '8.5.0', '>=')"),
    'installs without a license key or activation service' => !str_contains($installer, 'license_key')
        && !str_contains($installer, 'LicenseService::')
        && !str_contains($installer, 'PromexInstallationService::'),
    'runs versioned migrations non-interactively' => str_contains($installer, "->call('migrate', ['--force' => true])"),
    'requires an operator-chosen administrator password' => str_contains($installer, 'name="admin_password"')
        && str_contains($installer, 'strlen($adminPass) < 12')
        && str_contains($installer, 'password_hash($adminPass, PASSWORD_BCRYPT)')
        && !str_contains($installer, 'admin / 123456'),
    'fresh installations use a synchronous queue' => str_contains($installer, "'QUEUE_CONNECTION' => 'sync'"),
    'defaults delivery to operator-managed providers' => str_contains($installer, "'whatsapp_delivery_provider' => 'meta'")
        && str_contains($installer, "'email_delivery_provider' => 'disabled'")
        && str_contains($installer, "'WHATSAPP_MODE' => 'meta'"),
    'locks only after migration' => strpos($installer, "->call('migrate'") < strpos($installer, 'file_put_contents($lockFile'),
    'keeps Legacy Compatibility explicitly opt-in' => str_contains($installer, 'Legacy Compatibility remains off'),
    'advertises the installed framework generation' => str_contains($installer, 'Laravel 13 • Turnkey Edition'),
];

foreach ($checks as $name => $passed) {
    if (!$passed) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}

echo 'PASS: ' . count($checks) . ' one-click installer checks' . PHP_EOL;
