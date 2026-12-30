<?php
/**
 * Minimal .env reader.
 * Real environment variables take precedence over values in the .env file.
 */
declare(strict_types=1);

function load_env_file(string $path): array
{
    $values = [];
    if (!is_file($path) || !is_readable($path)) {
        return $values;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $values;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) {
            continue;
        }
        $key = trim($parts[0]);
        if (!preg_match('/^[A-Z0-9_]+$/i', $key)) {
            continue;
        }
        $value = trim($parts[1]);
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        $values[$key] = $value;
    }

    return $values;
}

function env(string $key, mixed $default = null): mixed
{
    $processValue = getenv($key);
    if ($processValue !== false) {
        return $processValue;
    }
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }
    $fileValues = $GLOBALS['tbp_env_file'] ?? [];
    if (is_array($fileValues) && array_key_exists($key, $fileValues)) {
        return $fileValues[$key];
    }
    return $default;
}

function env_bool(string $key, bool $default = false): bool
{
    $value = env($key, null);
    if ($value === null) {
        return $default;
    }
    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}
