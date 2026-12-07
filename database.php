<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    return $pdo;
}

function dbJsonEncode(mixed $value): string
{
    $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? 'null' : $encoded;
}

function dbJsonDecode(?string $json, mixed $default = []): mixed
{
    if ($json === null || $json === '') {
        return $default;
    }

    $decoded = json_decode($json, true);
    return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
}

function dbExecute(string $sql, array $params = []): bool
{
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

function dbFetchOne(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return is_array($row) ? $row : [];
}

function dbFetchAllRows(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function dbScalar(string $sql, array $params = [], mixed $default = null): mixed
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    return $value !== false ? $value : $default;
}

function dbInitSchema(): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $queries = [
        "CREATE TABLE IF NOT EXISTS bot_rate_limits (
    user_id VARCHAR(32) NOT NULL,
    scope_name VARCHAR(64) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at INT UNSIGNED NOT NULL,
    blocked_until INT UNSIGNED NULL,
    warned_at INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, scope_name),
    KEY idx_rate_limits_blocked_until (blocked_until),
    KEY idx_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS bot_settings (
            key_name VARCHAR(100) PRIMARY KEY,
            value_json LONGTEXT NOT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bot_stats (
            stat_key VARCHAR(100) PRIMARY KEY,
            value_json LONGTEXT NOT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bot_admins (
            admin_id VARCHAR(32) PRIMARY KEY,
            created_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS users (
            id VARCHAR(32) PRIMARY KEY,
            name VARCHAR(255) NULL,
            username VARCHAR(255) NULL,
            lang VARCHAR(32) NULL,
            role VARCHAR(32) NOT NULL DEFAULT 'user',
            step VARCHAR(191) NOT NULL DEFAULT 'none',
            last_lesson_id VARCHAR(32) NULL,
            current_course_id VARCHAR(32) NULL,
            blocked_until VARCHAR(64) NULL,
            purchased_courses_json LONGTEXT NOT NULL,
            completed_lessons_json LONGTEXT NOT NULL,
            passed_tests_json LONGTEXT NOT NULL,
            completed_courses_json LONGTEXT NOT NULL,
            data_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            INDEX idx_users_created_at (created_at),
            INDEX idx_users_current_course (current_course_id),
            INDEX idx_users_role (role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS courses (
            id VARCHAR(32) PRIMARY KEY,
            name_uz VARCHAR(255) NOT NULL,
            name_uz_cyrl VARCHAR(255) NOT NULL,
            description_uz LONGTEXT NULL,
            description_uz_cyrl LONGTEXT NULL,
            price VARCHAR(64) NOT NULL,
            channel_id VARCHAR(64) NULL,
            channel_title VARCHAR(255) NULL,
            channel_username VARCHAR(255) NULL,
            invite_link TEXT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            data_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            INDEX idx_courses_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS lessons (
            id VARCHAR(32) PRIMARY KEY,
            course_id VARCHAR(32) NOT NULL,
            title_uz VARCHAR(255) NOT NULL,
            title_uz_cyrl VARCHAR(255) NOT NULL,
            content_uz LONGTEXT NULL,
            content_uz_cyrl LONGTEXT NULL,
            video_file_id VARCHAR(255) NULL,
            video_file_unique_id VARCHAR(255) NULL,
            lesson_order INT NOT NULL DEFAULT 0,
            data_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            INDEX idx_lessons_course_order (course_id, lesson_order),
            INDEX idx_lessons_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS tests (
            id VARCHAR(32) PRIMARY KEY,
            course_id VARCHAR(32) NOT NULL,
            lesson_id VARCHAR(32) NOT NULL,
            question_uz LONGTEXT NOT NULL,
            question_uz_cyrl LONGTEXT NOT NULL,
            options_uz_json LONGTEXT NOT NULL,
            options_uz_cyrl_json LONGTEXT NOT NULL,
            correct_index INT NOT NULL DEFAULT 0,
            image_file_id VARCHAR(255) NULL,
            data_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            INDEX idx_tests_lesson (lesson_id),
            INDEX idx_tests_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS payments (
            id VARCHAR(32) PRIMARY KEY,
            user_id VARCHAR(32) NOT NULL,
            user_name VARCHAR(255) NULL,
            username VARCHAR(255) NULL,
            course_id VARCHAR(32) NOT NULL,
            course_name_uz VARCHAR(255) NULL,
            course_name_uz_cyrl VARCHAR(255) NULL,
            price VARCHAR(64) NULL,
            check_file_id VARCHAR(255) NULL,
            check_file_unique_id VARCHAR(255) NULL,
            status VARCHAR(32) NOT NULL,
            approved_by VARCHAR(32) NULL,
            rejected_by VARCHAR(32) NULL,
            created_at DATETIME NULL,
            approved_at DATETIME NULL,
            rejected_at DATETIME NULL,
            data_json LONGTEXT NULL,
            INDEX idx_payments_status_created (status, created_at),
            INDEX idx_payments_user (user_id),
            INDEX idx_payments_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS temp_data (
            user_id VARCHAR(32) PRIMARY KEY,
            data_json LONGTEXT NOT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS support_requests (
            id VARCHAR(32) PRIMARY KEY,
            user_id VARCHAR(32) NOT NULL,
            status VARCHAR(32) NOT NULL,
            taken_by VARCHAR(32) NULL,
            created_at DATETIME NULL,
            answered_at DATETIME NULL,
            data_json LONGTEXT NULL,
            INDEX idx_support_status (status),
            INDEX idx_support_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS user_results (
            user_id VARCHAR(32) PRIMARY KEY,
            tests_json LONGTEXT NOT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    $pdo = db();

    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }

    dbSeedDefaults();

    $initialized = true;
}

function dbSeedDefaults(): void
{
    $now = date('Y-m-d H:i:s');

    foreach (DEFAULT_SETTINGS as $key => $value) {
        dbExecute(
            'INSERT INTO bot_settings (key_name, value_json, updated_at) VALUES (:key_name, :value_json, :updated_at)
             ON DUPLICATE KEY UPDATE key_name = key_name',
            [
                'key_name' => $key,
                'value_json' => dbJsonEncode($value),
                'updated_at' => $now,
            ]
        );
    }

    foreach (DEFAULT_STATS as $key => $value) {
        dbExecute(
            'INSERT INTO bot_stats (stat_key, value_json, updated_at) VALUES (:stat_key, :value_json, :updated_at)
             ON DUPLICATE KEY UPDATE stat_key = stat_key',
            [
                'stat_key' => $key,
                'value_json' => dbJsonEncode($value),
                'updated_at' => $now,
            ]
        );
    }

    if (MAIN_ADMIN_ID !== '') {
        dbExecute(
            'INSERT INTO bot_admins (admin_id, created_at) VALUES (:admin_id, :created_at)
             ON DUPLICATE KEY UPDATE admin_id = admin_id',
            [
                'admin_id' => (string)MAIN_ADMIN_ID,
                'created_at' => $now,
            ]
        );
    }
}

function dbGetSetting(string $key, mixed $default = null): mixed
{
    $value = dbScalar('SELECT value_json FROM bot_settings WHERE key_name = :key LIMIT 1', ['key' => $key]);

    if ($value === null) {
        return $default;
    }

    return dbJsonDecode((string)$value, $default);
}

function dbSetSetting(string $key, mixed $value): bool
{
    return dbExecute(
        'INSERT INTO bot_settings (key_name, value_json, updated_at) VALUES (:key_name, :value_json, :updated_at)
         ON DUPLICATE KEY UPDATE value_json = VALUES(value_json), updated_at = VALUES(updated_at)',
        [
            'key_name' => $key,
            'value_json' => dbJsonEncode($value),
            'updated_at' => date('Y-m-d H:i:s'),
        ]
    );
}

function dbGetAllSettings(): array
{
    $rows = dbFetchAllRows('SELECT key_name, value_json FROM bot_settings');
    $settings = [];

    foreach ($rows as $row) {
        $settings[$row['key_name']] = dbJsonDecode($row['value_json'], null);
    }

    return $settings;
}

function dbGetStat(string $key, mixed $default = null): mixed
{
    $value = dbScalar('SELECT value_json FROM bot_stats WHERE stat_key = :key LIMIT 1', ['key' => $key]);

    if ($value === null) {
        return $default;
    }

    return dbJsonDecode((string)$value, $default);
}

function dbSetStat(string $key, mixed $value): bool
{
    return dbExecute(
        'INSERT INTO bot_stats (stat_key, value_json, updated_at) VALUES (:stat_key, :value_json, :updated_at)
         ON DUPLICATE KEY UPDATE value_json = VALUES(value_json), updated_at = VALUES(updated_at)',
        [
            'stat_key' => $key,
            'value_json' => dbJsonEncode($value),
            'updated_at' => date('Y-m-d H:i:s'),
        ]
    );
}

function dbGetAllStats(): array
{
    $rows = dbFetchAllRows('SELECT stat_key, value_json FROM bot_stats');
    $stats = [];

    foreach ($rows as $row) {
        $stats[$row['stat_key']] = dbJsonDecode($row['value_json'], null);
    }

    return $stats;
}
