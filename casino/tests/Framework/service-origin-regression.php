<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 3);
$read = static function (string $path) use ($root): string {
    $value = file_get_contents($root . '/' . $path);
    if (!is_string($value)) {
        throw new RuntimeException('Unable to read ' . $path);
    }
    return $value;
};

$checks = [
    'installer has no Hub dependency' => !str_contains($read('install.php'), 'clients.377.live'),
    'legacy game assets use local paths' => str_contains($read('casino/config/app.php'), "'game_cdn' => '/games/'"),
    'older socket configuration files use the operator bridge' => str_contains($read('.htaccess'), 'games/socket_config2?'),
    'CEDAR settlement uses the packaged engine' => str_contains($read('casino/app/Services/PromexCedarService.php'), '/resources/cedar'),
];

foreach ($checks as $name => $passed) {
    if (!$passed) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    echo 'PASS: ' . $name . PHP_EOL;
}
echo 'PASS: ' . count($checks) . ' service-origin checks' . PHP_EOL;
