<?php
// config/env.php — Chargeur léger de variables d'environnement (.env) sans dépendances externes

if (!function_exists('load_app_env')) {
    function load_app_env(string $envFile): void {
        static $loaded = false;
        if ($loaded || !is_readable($envFile)) {
            return;
        }
        $loaded = true;
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if ($key === '') {
                continue;
            }
            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if (getenv($key) === false) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }

    function env_val(string $key, string $default = ''): string {
        $v = getenv($key);
        if ($v !== false && $v !== '') {
            return (string)$v;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        return $default;
    }
}

load_app_env(dirname(__DIR__) . '/.env');
