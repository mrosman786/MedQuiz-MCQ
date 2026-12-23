<?php
/**
 * Application config.
 *
 * Reads DB credentials and overrides from a `.env` file in the project root,
 * if present. Falls back to the defaults below otherwise.
 *
 * Server environment variables (e.g. Apache SetEnv) take precedence over
 * .env, which lets you override on a per-host basis without editing files.
 */

(static function (): void {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;

    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_readable($envFile)) return;

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (!str_contains($line, '=')) continue;

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if ($key === '' || !preg_match('/^[A-Z_][A-Z0-9_]*$/i', $key)) continue;

        // Strip matching surrounding quotes.
        $len = strlen($value);
        if ($len >= 2 && (
            ($value[0] === '"'  && $value[$len - 1] === '"') ||
            ($value[0] === "'"  && $value[$len - 1] === "'")
        )) {
            $value = substr($value, 1, -1);
        }

        // Don't override values already in the real environment.
        if (getenv($key) !== false) continue;

        putenv("$key=$value");
        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
    }
})();

return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'name'    => getenv('DB_NAME') ?: 'mcq_app',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'      => getenv('APP_NAME')    ?: 'MedQuiz',
        'tagline'   => getenv('APP_TAGLINE') ?: 'FCPS-I MCQ Practice',
        'session'   => getenv('APP_SESSION') ?: 'mcq_sess',
    ],
];
