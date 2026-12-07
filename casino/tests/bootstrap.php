<?php

use Symfony\Component\Process\Process;

require_once __DIR__.'/../vendor/autoload.php';

// Build the test caches in Artisan's own process so PHPUnit keeps its handlers.
$root = dirname(__DIR__);
$environment = array_filter($_SERVER, 'is_string');
foreach (['config:cache', 'event:cache'] as $command) {
    (new Process([PHP_BINARY, 'artisan', $command], $root, $environment))->mustRun();
}
