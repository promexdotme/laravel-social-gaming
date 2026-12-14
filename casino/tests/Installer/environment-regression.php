<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../../vendor/autoload.php';

use Dotenv\Dotenv;
use VanguardLTE\Support\InstallerEnvironment;

$literal = 'QA "database" \\ paths and ${PROFILE_NAME} with $1';
$template = "PROFILE_NAME=example\r\nDB_PASSWORD=old\r\nAPP_ENV=production\r\n";
$parsed = Dotenv::parse(InstallerEnvironment::render($template, ['DB_PASSWORD' => $literal]));
if ($parsed !== ['PROFILE_NAME' => 'example', 'DB_PASSWORD' => $literal, 'APP_ENV' => 'production']) {
    throw new RuntimeException('Installer environment values did not round-trip literally.');
}

try {
    InstallerEnvironment::render($template, ['DB_PASSWORD' => "Line one\nLine two"]);
    throw new RuntimeException('Installer accepted a multiline value.');
} catch (InvalidArgumentException) {
    // Installation accepts single-line configuration values only.
}

$rules = (new VanguardLTE\Http\Requests\User\UpdateProfileDetailsRequest())->rules();
if (array_keys($rules) !== ['first_name', 'last_name', 'birthday', 'language']) {
    throw new RuntimeException('Unexpected writable legacy profile fields.');
}
echo "PASS: literal installer settings, multiline rejection and profile field restrictions.\n";
