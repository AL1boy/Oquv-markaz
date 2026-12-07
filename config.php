<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Tashkent');

function loadEnvFile(string $path): void
{
    static $loaded = [];

    if (isset($loaded[$path]) || !is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        return;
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

        $name = trim($parts[0]);
        $value = trim($parts[1]);

        if ($name === '') {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    $loaded[$path] = true;
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    $normalized = strtolower((string)$value);

    if ($normalized === 'true') {
        return true;
    }

    if ($normalized === 'false') {
        return false;
    }

    if ($normalized === 'null') {
        return null;
    }

    return $value;
}

loadEnvFile(__DIR__ . '/.env');

define('APP_DEBUG', (bool)env('APP_DEBUG', false));
define('APP_LOG_UPDATES', (bool)env('APP_LOG_UPDATES', false));

define('BOT_TOKEN', (string)env('BOT_TOKEN', ''));
define('MAIN_ADMIN_ID', (string)env('MAIN_ADMIN_ID', ''));
define('BACKUP_SECRET_KEY', (string)env('BACKUP_SECRET_KEY', ''));
define('TELEGRAM_WEBHOOK_SECRET', (string)env('TELEGRAM_WEBHOOK_SECRET', ''));

define('DB_HOST', (string)env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string)env('DB_PORT', '3306'));
define('DB_NAME', (string)env('DB_NAME', 'pravachibot'));
define('DB_USER', (string)env('DB_USER', 'root'));
define('DB_PASS', (string)env('DB_PASS', ''));
define('DB_CHARSET', (string)env('DB_CHARSET', 'utf8mb4'));

define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . '/data');
define('LOGS_PATH', BASE_PATH . '/logs');
define('LANG_PATH', BASE_PATH . '/languages');

define('USERS_PATH', DATA_PATH . '/users');
define('COURSES_PATH', DATA_PATH . '/courses');
define('LESSONS_PATH', DATA_PATH . '/lessons');
define('TESTS_PATH', DATA_PATH . '/tests');
define('PAYMENTS_PATH', DATA_PATH . '/payments');
define('STEPS_PATH', DATA_PATH . '/steps');
define('TEMP_PATH', DATA_PATH . '/temp');
define('RESULTS_PATH', DATA_PATH . '/results');
define('JOINREQUESTS_PATH', DATA_PATH . '/joinrequests');

define('BOT_LOG_FILE', LOGS_PATH . '/bot.log');
define('SETTINGS_FILE', DATA_PATH . '/settings.json');
define('ADMINS_FILE', DATA_PATH . '/admins.json');
define('STATS_FILE', DATA_PATH . '/stats.json');

define('API_URL', BOT_TOKEN !== '' ? 'https://api.telegram.org/bot' . BOT_TOKEN . '/' : '');
define('FILE_URL', BOT_TOKEN !== '' ? 'https://api.telegram.org/file/bot' . BOT_TOKEN . '/' : '');

define('DEFAULT_LANG', 'uz');

const AVAILABLE_LANGUAGES = [
    'uz' => "🇺🇿 O'zbekcha",
    'uz_cyrl' => "🇺🇿 Ўзбекча",
];

const DEFAULT_USER_DATA = [
    'lang' => null,
    'role' => 'user',
    'step' => 'none',
    'last_lesson_id' => null,
    'current_course_id' => null,
    'purchased_courses' => [],
    'completed_lessons' => [],
    'passed_tests' => [],
    'completed_courses' => [],
    'blocked_until' => null,
    'created_at' => null,
];

const DEFAULT_SETTINGS = [
    'notifications' => [
    'new_user' => true,
    'card_info' => true,
    'force_sub' => true,
    'courses' => true,
    'lessons' => true,
    'tests' => true,
    'admins' => true,
    'settings' => true,
    'broadcast' => true,
],
    
    'bot_enabled' => true,
    'bot_off_message' => "Bot vaqtincha ishlamayapti. Keyinroq qayta urinib ko'ring.",
    'card_number' => '8600 0000 0000 0000',
    'card_holder' => 'F.I.SH',
    'force_subscription' => false,
    'required_channels' => [],
    'test_enabled' => true,
    'questions_per_test' => 10,
    'passing_percent' => 70,
    'time_limit_minutes' => 15,
    'attempt_limit' => 3,
    'shuffle_questions' => true,
    'shuffle_options' => true,
    'show_detailed_results' => true,
    'lesson_delay_enabled' => false,
    'lesson_delay_minutes' => 120,
];

const DEFAULT_STATS = [
    'users_count' => 0,
    'payments_pending' => 0,
    'payments_approved' => 0,
    'payments_rejected' => 0,
    'courses_completed' => 0,
];

const PAYMENT_STATUS_PENDING = 'pending';
const PAYMENT_STATUS_APPROVED = 'approved';
const PAYMENT_STATUS_REJECTED = 'rejected';

const TEST_STATUS_ACTIVE = 'active';
const TEST_STATUS_FINISHED = 'finished';
const TEST_STATUS_ABORTED = 'aborted';
const TEST_STATUS_TIMEOUT = 'timeout';
