<?php

declare(strict_types=1);

namespace VanguardLTE\Support;

use InvalidArgumentException;

final class InstallerEnvironment
{
    public static function render(string $template, array $settings): string
    {
        foreach ($settings as $key => $value) {
            if (!is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new InvalidArgumentException("Invalid environment value for {$key}. Use a single line.");
            }

            $quoted = '"' . strtr($value, ['\\' => '\\\\', '"' => '\\"', '$' => '\\$']) . '"';
            $line = $key . '=' . $quoted;
            $pattern = '/^' . preg_quote($key, '/') . '=[^\r\n]*/m';
            if (preg_match($pattern, $template)) {
                $template = preg_replace_callback($pattern, static fn () => $line, $template);
            } else {
                $template = rtrim($template) . "\n" . $line . "\n";
            }
        }

        return trim($template) . "\n";
    }
}
