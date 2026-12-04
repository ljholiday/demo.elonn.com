<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Minimal dotenv loader for shared-hosting PHP deployments.
 */
final class Environment
{
    public static function load(string $basePath): void
    {
        $file = rtrim($basePath, '/') . '/.env';
        if (!is_file($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $position = strpos($line, '=');
            if ($position === false) {
                continue;
            }

            $key = trim(substr($line, 0, $position));
            if ($key === '') {
                continue;
            }

            $value = self::parseValue(trim(substr($line, $position + 1)));

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key . '=' . $value);
        }
    }

    private static function parseValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $first = $value[0];
        $last = $value[strlen($value) - 1];

        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            $value = substr($value, 1, -1);
            if ($first === '"') {
                $value = str_replace(['\\"', '\\n', '\\r', '\\t'], ['"', "\n", "\r", "\t"], $value);
            }

            return $value;
        }

        $hash = strpos($value, ' #');
        if ($hash !== false) {
            $value = trim(substr($value, 0, $hash));
        }

        return $value;
    }
}
