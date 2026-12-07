<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=utf-8');

require __DIR__ . '/config.php';

echo "PHP: " . PHP_VERSION . "\n";
echo "BOT_TOKEN: " . (BOT_TOKEN !== '' ? 'bor (' . explode(':', BOT_TOKEN)[0] . ')' : 'BO\'SH') . "\n";
echo "MAIN_ADMIN_ID: " . (MAIN_ADMIN_ID !== '' ? 'bor' : 'BO\'SH') . "\n";
echo "WEBHOOK_SECRET: " . (TELEGRAM_WEBHOOK_SECRET !== '' ? 'bor, uzunligi ' . strlen(TELEGRAM_WEBHOOK_SECRET) . ', toza=' . (preg_match('/^[A-Za-z0-9_-]+$/', TELEGRAM_WEBHOOK_SECRET) ? 'ha' : 'YO\'Q') : 'bo\'sh') . "\n";
echo "pdo_mysql: " . (extension_loaded('pdo_mysql') ? 'ha' : 'YO\'Q') . ", curl: " . (extension_loaded('curl') ? 'ha' : 'YO\'Q') . "\n";

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "DB ulanish: OK\n";
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Jadvallar (" . count($tables) . "): " . implode(', ', $tables) . "\n";
} catch (Throwable $e) {
    echo "DB XATO: " . $e->getMessage() . "\n";
}

echo "logs yoziladi: " . (is_writable(__DIR__ . '/logs') ? 'ha' : 'YO\'Q') . "\n";
echo "data yoziladi: " . (is_writable(__DIR__ . '/data') ? 'ha' : 'YO\'Q') . "\n";
echo "schema marker: " . (file_exists(__DIR__ . '/data/.schema_bootstrap_done') ? 'BOR (jadvallar bo\'sh bo\'lsa o\'chiring)' : 'yo\'q') . "\n";