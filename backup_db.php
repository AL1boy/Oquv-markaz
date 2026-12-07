<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

function backupRequestSecret(): string
{
    $header = $_SERVER['HTTP_X_BACKUP_SECRET'] ?? '';
    if ($header !== '') {
        return (string)$header;
    }

    $query = $_GET['key'] ?? '';
    return (string)$query;
}

if (php_sapi_name() !== 'cli') {
    $key = backupRequestSecret();
    $secret = defined('BACKUP_SECRET_KEY') ? (string)BACKUP_SECRET_KEY : '';

    if ($secret === '' || !hash_equals($secret, $key)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

require_once dirname(__DIR__) . '/database.php';
require_once dirname(__DIR__) . '/functions.php';

const BACKUP_RETENTION_DAYS = 14;
const BACKUP_MAX_FILES = 14;

function backupBaseDir(): string
{
    return dirname(__DIR__) . '/storage/backups';
}

function ensureBackupDir(): string
{
    $dir = backupBaseDir();

    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Backup papkasini yaratib bo‘lmadi: ' . $dir);
    }

    $htaccess = $dir . '/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }

    $index = $dir . '/index.html';
    if (!file_exists($index)) {
        file_put_contents($index, '');
    }

    return $dir;
}

function ensureBackupLogTable(): void
{
    dbExecute(
        "CREATE TABLE IF NOT EXISTS backup_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            filename VARCHAR(255) NULL,
            file_size BIGINT UNSIGNED NULL,
            status VARCHAR(20) NOT NULL,
            message TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_backup_logs_status (status),
            KEY idx_backup_logs_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function writeBackupLog(string $status, ?string $filename, ?int $fileSize, ?string $message): void
{
    ensureBackupLogTable();

    dbExecute(
        "INSERT INTO backup_logs (filename, file_size, status, message, created_at)
         VALUES (:filename, :file_size, :status, :message, NOW())",
        [
            ':filename' => $filename,
            ':file_size' => $fileSize,
            ':status' => $status,
            ':message' => $message,
        ]
    );
}

function backupText(string $uid, string $key): string
{
    if (function_exists('t')) {
        return (string)t($uid, $key);
    }

    return $key;
}

function formatBackupBytesLocal(int $bytes): string
{
    if ($bytes >= 1024 * 1024 * 1024) {
        return round($bytes / 1024 / 1024 / 1024, 2) . ' GB';
    }

    if ($bytes >= 1024 * 1024) {
        return round($bytes / 1024 / 1024, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' B';
}

function notifyBackupFailure(string $message): void
{
    if (!defined('MAIN_ADMIN_ID') || !defined('BOT_TOKEN')) {
        return;
    }

    $uid = (string)MAIN_ADMIN_ID;
    if ($uid === '' || (string)BOT_TOKEN === '') {
        return;
    }

    $title = backupText($uid, 'admin_backup_error_title');
    sendMessage(
        $uid,
        $title . ":\n<code>" . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>'
    );
}

function exportValue(PDO $pdo, mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }

    if (is_bool($value)) {
        return $value ? '1' : '0';
    }

    if (is_int($value) || is_float($value)) {
        return (string)$value;
    }

    return $pdo->quote((string)$value);
}

function getTableNames(PDO $pdo): array
{
    $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);

    return array_map(
        static fn(array $row): string => (string)$row[0],
        $rows
    );
}

function writeHeader($handle): void
{
    fwrite($handle, "-- Pravachibot backup\n");
    fwrite($handle, '-- Generated at: ' . date('Y-m-d H:i:s') . "\n\n");
    fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
    fwrite($handle, "SET AUTOCOMMIT = 0;\n");
    fwrite($handle, "START TRANSACTION;\n");
    fwrite($handle, "SET time_zone = \"+00:00\";\n");
    fwrite($handle, "SET NAMES utf8mb4;\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
}

function writeFooter($handle): void
{
    fwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
    fwrite($handle, "COMMIT;\n");
}

function exportTableSchema(PDO $pdo, $handle, string $table): void
{
    $stmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new RuntimeException("SHOW CREATE TABLE ishlamadi: {$table}");
    }

    $createSql = $row['Create Table'] ?? array_values($row)[1] ?? null;

    if (!$createSql) {
        throw new RuntimeException("CREATE TABLE SQL topilmadi: {$table}");
    }

    fwrite($handle, "-- Table structure for `{$table}`\n");
    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
    fwrite($handle, $createSql . ";\n\n");
}

function exportTableData(PDO $pdo, $handle, string $table): int
{
    $stmt = $pdo->query("SELECT * FROM `{$table}`", PDO::FETCH_ASSOC);

    $rowsCount = 0;
    $batch = [];
    $columns = null;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rowsCount++;

        if ($columns === null) {
            $columns = array_keys($row);
        }

        $values = [];
        foreach ($row as $value) {
            $values[] = exportValue($pdo, $value);
        }

        $batch[] = '(' . implode(', ', $values) . ')';

        if (count($batch) >= 300) {
            $columnSql = '`' . implode('`, `', $columns) . '`';
            fwrite($handle, "INSERT INTO `{$table}` ({$columnSql}) VALUES\n" . implode(",\n", $batch) . ";\n\n");
            $batch = [];
        }
    }

    if ($columns !== null && $batch !== []) {
        $columnSql = '`' . implode('`, `', $columns) . '`';
        fwrite($handle, "INSERT INTO `{$table}` ({$columnSql}) VALUES\n" . implode(",\n", $batch) . ";\n\n");
    }

    return $rowsCount;
}

function closeFileHandle(&$handle): void
{
    if (is_resource($handle)) {
        fclose($handle);
    }

    $handle = null;
}

function closeGzipHandle(&$handle): void
{
    if (is_resource($handle)) {
        gzclose($handle);
    }

    $handle = null;
}

function compressBackup(string $sqlFile): string
{
    if (!function_exists('gzopen')) {
        return $sqlFile;
    }

    $gzFile = $sqlFile . '.gz';
    $in = null;
    $out = null;

    try {
        $in = fopen($sqlFile, 'rb');
        if (!is_resource($in)) {
            return $sqlFile;
        }

        $out = gzopen($gzFile, 'wb9');
        if (!is_resource($out)) {
            closeFileHandle($in);
            return $sqlFile;
        }

        while (!feof($in)) {
            $chunk = fread($in, 1024 * 512);
            if ($chunk === false) {
                throw new RuntimeException('Backup faylini o‘qib bo‘lmadi.');
            }

            gzwrite($out, $chunk);
        }

        closeFileHandle($in);
        closeGzipHandle($out);

        if (is_file($sqlFile)) {
            unlink($sqlFile);
        }

        return $gzFile;
    } finally {
        closeFileHandle($in);
        closeGzipHandle($out);
    }
}

function cleanupOldBackups(string $dir): void
{
    $files = glob($dir . '/db_backup_*.sql*') ?: [];

    usort(
        $files,
        static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a)
    );

    $now = time();

    foreach ($files as $index => $file) {
        $tooOld = filemtime($file) < ($now - (BACKUP_RETENTION_DAYS * 86400));
        $tooMany = $index >= BACKUP_MAX_FILES;

        if ($tooOld || $tooMany) {
            @unlink($file);
        }
    }
}

function runBackup(): array
{
    $dir = ensureBackupDir();
    $pdo = db();
    $tables = getTableNames($pdo);

    if ($tables === []) {
        throw new RuntimeException('Backup uchun jadval topilmadi.');
    }

    $filename = 'db_backup_' . date('Y_m_d_His') . '.sql';
    $sqlFile = $dir . '/' . $filename;
    $handle = fopen($sqlFile, 'wb');

    if (!is_resource($handle)) {
        throw new RuntimeException('Backup faylini ochib bo‘lmadi: ' . $sqlFile);
    }

    $totalRows = 0;

    try {
        writeHeader($handle);

        foreach ($tables as $table) {
            exportTableSchema($pdo, $handle, $table);
            $totalRows += exportTableData($pdo, $handle, $table);
        }

        writeFooter($handle);
        closeFileHandle($handle);

        $finalFile = compressBackup($sqlFile);
        cleanupOldBackups($dir);

        return [
            'file' => $finalFile,
            'name' => basename($finalFile),
            'size' => is_file($finalFile) ? (int)(filesize($finalFile) ?: 0) : 0,
            'rows' => $totalRows,
            'tables' => count($tables),
        ];
    } catch (Throwable $e) {
        closeFileHandle($handle);

        if (is_file($sqlFile)) {
            @unlink($sqlFile);
        }

        throw $e;
    }
}

function buildBackupTelegramCaption(
    string $uid,
    string $fileName,
    int $fileSize,
    int $tables,
    int $rows,
    ?int $timestamp = null
): string {
    $safeFileName = htmlspecialchars($fileName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeSize = htmlspecialchars(formatBackupBytesLocal($fileSize), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeDate = htmlspecialchars(date('Y-m-d H:i:s', $timestamp ?? time()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $lines = [
        backupText($uid, 'admin_backup_caption_title'),
        backupText($uid, 'admin_backup_label_file') . ': <code>' . $safeFileName . '</code>',
        backupText($uid, 'admin_backup_label_size') . ': ' . $safeSize,
        backupText($uid, 'admin_backup_label_date') . ': <code>' . $safeDate . '</code>',
        backupText($uid, 'admin_backup_label_tables') . ': ' . $tables,
        backupText($uid, 'admin_backup_label_rows') . ': ' . $rows,
    ];

    return implode("\n", $lines);
}

function sendBackupDocumentToMainAdmin(array $result): void
{
    if (!defined('MAIN_ADMIN_ID') || (string)MAIN_ADMIN_ID === '') {
        return;
    }

    if (!function_exists('sendDocumentFile')) {
        return;
    }

    $uid = (string)MAIN_ADMIN_ID;
    $filePath = (string)$result['file'];
    $fileName = (string)$result['name'];
    $fileSize = (int)$result['size'];
    $tables = (int)$result['tables'];
    $rows = (int)$result['rows'];

    if (!is_file($filePath)) {
        return;
    }

    $caption = buildBackupTelegramCaption(
        $uid,
        $fileName,
        $fileSize,
        $tables,
        $rows,
        filemtime($filePath) ?: time()
    );

    $response = sendDocumentFile($uid, $filePath, $caption);

    if (!is_array($response) || !($response['ok'] ?? false)) {
        sendMessage($uid, backupText($uid, 'admin_backup_send_failed'));
    }
}

try {
    $result = runBackup();

    writeBackupLog(
        'success',
        $result['name'],
        (int)$result['size'],
        'Tables: ' . $result['tables'] . ', Rows: ' . $result['rows']
    );

    sendBackupDocumentToMainAdmin($result);

    echo 'OK: ' . $result['name'] . PHP_EOL;
} catch (Throwable $e) {
    $message = $e->getMessage();

    writeBackupLog('error', null, null, $message);
    notifyBackupFailure($message);

    if (function_exists('botLog')) {
        botLog('error', 'Backup failed', ['message' => $message]);
    }

    http_response_code(500);
    echo 'ERROR: ' . $message . PHP_EOL;
}