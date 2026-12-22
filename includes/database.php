<?php
$fail = static function ($message) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    exit($message);
};

$dotenvValues = [];
$dotenvPath = dirname(__DIR__) . '/.env';

if (is_file($dotenvPath)) {
    $dotenvLines = file($dotenvPath, FILE_IGNORE_NEW_LINES);
    if ($dotenvLines === false) {
        error_log('Unable to read the .env configuration file.');
        $fail('Impossible de lire la configuration de la base de données.');
    }

    foreach ($dotenvLines as $line) {
        if (preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', trim($line), $matches) !== 1) {
            continue;
        }

        if (!in_array($matches[1], ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'], true)) {
            continue;
        }

        $value = trim($matches[2]);
        $quote = substr($value, 0, 1);
        if (strlen($value) >= 2 && ($quote === '"' || $quote === "'") && substr($value, -1) === $quote) {
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        $dotenvValues[$matches[1]] = $value;
    }
}

$getDatabaseSetting = static function ($name, $default = null) use ($dotenvValues) {
    $environmentValue = getenv($name);
    return $environmentValue !== false ? $environmentValue : ($dotenvValues[$name] ?? $default);
};

$databaseHost = $getDatabaseSetting('DB_HOST', 'localhost');
$databasePort = $getDatabaseSetting('DB_PORT', '3306');
$databaseName = $getDatabaseSetting('DB_NAME', 'mari_mmorgane');
$databaseUser = $getDatabaseSetting('DB_USER');
$databasePassword = $getDatabaseSetting('DB_PASSWORD');

if ($databaseUser === null || $databasePassword === null) {
    error_log('Database configuration is missing DB_USER or DB_PASSWORD.');
    $fail('La connexion à la base de données n’est pas configurée.');
}

try {
    return new PDO(
        "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4",
        $databaseUser,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    $fail('Impossible de se connecter à la base de données.');
}
