<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function bot(string $method, array $data = []): array
{
    if (BOT_TOKEN === '' || API_URL === '') {
        botLog('error', 'BOT_TOKEN is not configured', ['method' => $method]);
        return [];
    }

    $url = API_URL . $method;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        botLog('error', 'cURL error', [
            'method' => $method,
            'error' => $error,
        ]);
    }

    $decoded = json_decode((string)$response, true);

    if (!is_array($decoded)) {
        botLog('error', 'Invalid Telegram API response', [
            'method' => $method,
            'response' => $response,
        ]);

        return [];
    }

    if (!(bool)($decoded['ok'] ?? false)) {
        botLog('error', 'Telegram API request failed', [
            'method' => $method,
            'request' => maskSensitiveArray($data),
            'response' => $decoded,
        ]);
    }

    return $decoded;
}

function maskSensitiveArray(array $data): array
{
    $masked = $data;

    foreach (['text', 'caption'] as $field) {
        if (isset($masked[$field])) {
            $value = (string)$masked[$field];
            $masked[$field] = mb_substr($value, 0, 300) . (mb_strlen($value) > 300 ? '…' : '');
        }
    }

    return $masked;
}

function sendMessage(string|int $chat_id, string $text, array $params = []): array
{
    $data = array_merge([
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML',
    ], $params);

    return bot('sendMessage', $data);
}

function sendPhoto(string|int $chat_id, string $photo, ?string $caption = null, array $params = []): array
{
    $data = array_merge([
        'chat_id' => $chat_id,
        'photo' => $photo,
        'caption' => $caption,
        'parse_mode' => 'HTML',
    ], $params);

    return bot('sendPhoto', $data);
}

function answerCallback(string $callback_id, ?string $text = null): array
{
    $data = [
        'callback_query_id' => $callback_id,
    ];

    if ($text !== null) {
        $data['text'] = $text;
    }

    return bot('answerCallbackQuery', $data);
}

function botLog(string $type, string $message, array $context = []): void
{
    if (!is_dir(LOGS_PATH)) {
        mkdir(LOGS_PATH, 0777, true);
    }

    $line = '[' . date('Y-m-d H:i:s') . '] ';
    $line .= strtoupper($type) . ' ';
    $line .= $message;

    if (!empty($context)) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    $line .= PHP_EOL;

    file_put_contents(BOT_LOG_FILE, $line, FILE_APPEND);
}

function ensureProjectDirectories(): void
{
    $dirs = [
        DATA_PATH,
        USERS_PATH,
        COURSES_PATH,
        LESSONS_PATH,
        TESTS_PATH,
        PAYMENTS_PATH,
        STEPS_PATH,
        TEMP_PATH,
        RESULTS_PATH,
        JOINREQUESTS_PATH,
        LOGS_PATH,
    ];

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

function schemaInitMarkerFile(): string
{
    return DATA_PATH . '/.schema_bootstrap_done';
}

function ensureProjectFiles(): void
{
    if (!file_exists(BOT_LOG_FILE)) {
        file_put_contents(BOT_LOG_FILE, '');
    }

    $marker = schemaInitMarkerFile();

    if (file_exists($marker)) {
        return;
    }

    dbInitSchema();
    file_put_contents($marker, date('c'));
}

function getStats(): array
{
    $stats = array_merge(DEFAULT_STATS, dbGetAllStats());

    foreach (DEFAULT_STATS as $key => $value) {
        if (!array_key_exists($key, $stats)) {
            $stats[$key] = $value;
        }
    }

    return $stats;
}

function saveStats(array $stats): bool
{
    foreach ($stats as $key => $value) {
        dbSetStat((string)$key, $value);
    }

    return true;
}

function getSettings(): array
{
    $settings = array_merge(DEFAULT_SETTINGS, dbGetAllSettings());

    foreach (DEFAULT_SETTINGS as $key => $value) {
        if (!array_key_exists($key, $settings)) {
            $settings[$key] = $value;
        }
    }

    return $settings;
}

function getSettingValue(string $key, mixed $default = null): mixed
{
    $settings = getSettings();

    if (array_key_exists($key, $settings)) {
        return $settings[$key];
    }

    return $default;
}

function isAdmin(string|int $user_id): bool
{
    $userId = (string)$user_id;

    if ($userId === '' || MAIN_ADMIN_ID === '') {
        return false;
    }

    if ($userId === (string)MAIN_ADMIN_ID) {
        return true;
    }

    $exists = dbScalar(
        'SELECT admin_id FROM bot_admins WHERE admin_id = :admin_id LIMIT 1',
        ['admin_id' => $userId]
    );

    return $exists !== null;
}

function t(string|int|null $uid, string $key): string
{
    $lang = DEFAULT_LANG;

    if ($uid && function_exists('getUserLang')) {
        $lang = getUserLang((string)$uid);
    }

    $file = LANG_PATH . '/' . $lang . '.php';

    if (!file_exists($file)) {
        return $key;
    }

    static $translations = [];

    if (!isset($translations[$lang])) {
        $translations[$lang] = include $file;
    }

    return isset($translations[$lang][$key]) ? (string)$translations[$lang][$key] : $key;
}

function latinToCyrillic(string $text): string
{
    $map = [
        "O‘" => "Ў", "G‘" => "Ғ", "Yo" => "Ё", "Yu" => "Ю", "Ya" => "Я",
        "Ye" => "Е", "Sh" => "Ш", "Ch" => "Ч", "Ng" => "Нг",
        "o‘" => "ў", "g‘" => "ғ", "yo" => "ё", "yu" => "ю", "ya" => "я",
        "ye" => "е", "sh" => "ш", "ch" => "ч", "ng" => "нг",
        "A" => "А", "B" => "Б", "D" => "Д", "E" => "Э", "F" => "Ф",
        "G" => "Г", "H" => "Ҳ", "I" => "И", "J" => "Ж", "K" => "К",
        "L" => "Л", "M" => "М", "N" => "Н", "O" => "О", "P" => "П",
        "Q" => "Қ", "R" => "Р", "S" => "С", "T" => "Т", "U" => "У",
        "V" => "В", "X" => "Х", "Y" => "Й", "Z" => "З",
        "a" => "а", "b" => "б", "d" => "д", "e" => "э", "f" => "ф",
        "g" => "г", "h" => "ҳ", "i" => "и", "j" => "ж", "k" => "к",
        "l" => "л", "m" => "м", "n" => "н", "o" => "о", "p" => "п",
        "q" => "қ", "r" => "р", "s" => "с", "t" => "т", "u" => "у",
        "v" => "в", "x" => "х", "y" => "й", "z" => "з",
        "'" => "ʼ",
    ];

    return strtr($text, $map);
}

function escapeHtml(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function toggleSetting(string $key): void
{
    $settings = getSettings();
    $current = isset($settings[$key]) ? (bool)$settings[$key] : false;
    updateSetting($key, !$current);
}

function updateSetting(string $key, mixed $value): void
{
    dbSetSetting($key, $value);
}

function createCourseJoinRequestLink(string|int $channel_id): string
{
    $response = bot('createChatInviteLink', [
        'chat_id' => $channel_id,
        'creates_join_request' => true,
    ]);

    if (isset($response['ok'], $response['result']['invite_link']) && $response['ok']) {
        return (string)$response['result']['invite_link'];
    }

    return '';
}

function formatPaymentAdminMessage(string|int $admin_id, array $payment): string
{
    $text = t($admin_id, 'new_payment_check') . "\n\n";
    $text .= '👤 ' . escapeHtml($payment['user_name'] ?? '-') . "\n";
    $text .= '🆔 ' . escapeHtml($payment['user_id'] ?? '-') . "\n";
    $text .= '📚 ' . escapeHtml($payment['course_name_uz'] ?? '-') . "\n";
    $text .= '💰 ' . escapeHtml($payment['price'] ?? '-');

    return $text;
}

function sendPaymentToAdmins(array $payment): void
{
    $admins = getAdmins();

    if (empty($admins)) {
        return;
    }

    foreach ($admins as $admin_id) {
        $text = formatPaymentAdminMessage($admin_id, $payment);
        $inline = [
            [
                [
                    'text' => t($admin_id, 'approve_button'),
                    'callback_data' => 'approve_payment_' . $payment['id'],
                ],
                [
                    'text' => t($admin_id, 'reject_button'),
                    'callback_data' => 'reject_payment_' . $payment['id'],
                ],
            ],
        ];

        $params = [
            'reply_markup' => json_encode([
                'inline_keyboard' => $inline,
            ], JSON_UNESCAPED_UNICODE),
        ];

        if (!empty($payment['check_file_id'])) {
            sendPhoto($admin_id, (string)$payment['check_file_id'], $text, $params);
            continue;
        }

        sendMessage($admin_id, $text, $params);
    }
}

function getAllAdminIds(): array
{
    return getAdmins();
}

function sendSupportRequestToAdmins(string|int $uid, string|int $chat_id, object $message): void
{
    $user = getUser((string)$uid);
    $admins = getAllAdminIds();
    $support = createSupportRequest((string)$uid);

    $userName = escapeHtml($user['name'] ?? '-');
    $username = !empty($user['username']) ? '@' . escapeHtml($user['username']) : '';

    foreach ($admins as $admin_id) {
        $header = t($admin_id, 'support_new_request') . "\n\n";
        $header .= "👤 {$userName} {$username}\n";
        $header .= '🆔 ' . escapeHtml($uid) . "\n";
        $header .= '🎫 #' . escapeHtml($support['id'] ?? '');

        sendMessage($admin_id, $header);

        if (isset($message->message_id)) {
            bot('copyMessage', [
                'chat_id' => $admin_id,
                'from_chat_id' => $chat_id,
                'message_id' => $message->message_id,
            ]);
        }

        sendMessage($admin_id, t($admin_id, 'support_from_user'), [
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [
                        [
                            'text' => t($admin_id, 'support_reply_button'),
                            'callback_data' => 'support_reply_' . ($support['id'] ?? ''),
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }
}

function getAdmins(): array
{
    $rows = dbFetchAllRows('SELECT admin_id FROM bot_admins ORDER BY created_at ASC, admin_id ASC');

    $admins = [];
    foreach ($rows as $row) {
        $admins[] = (string)$row['admin_id'];
    }

    if (MAIN_ADMIN_ID !== '' && !in_array((string)MAIN_ADMIN_ID, $admins, true)) {
        $admins[] = (string)MAIN_ADMIN_ID;
    }

    return array_values(array_unique($admins));
}

function addAdminId(string|int $admin_id): bool|string
{
    $adminId = trim((string)$admin_id);

    if ($adminId === '') {
        return false;
    }

    if (in_array($adminId, getAdmins(), true)) {
        return 'exists';
    }

    return dbExecute(
        'INSERT INTO bot_admins (admin_id, created_at) VALUES (:admin_id, :created_at)',
        [
            'admin_id' => $adminId,
            'created_at' => date('Y-m-d H:i:s'),
        ]
    );
}

function removeAdminId(string|int $admin_id): bool|string
{
    $adminId = trim((string)$admin_id);

    if ($adminId === '' || $adminId === (string)MAIN_ADMIN_ID) {
        return 'protected';
    }

    if (!in_array($adminId, getAdmins(), true)) {
        return 'not_found';
    }

    return dbExecute('DELETE FROM bot_admins WHERE admin_id = :admin_id', ['admin_id' => $adminId]);
}

function isBotEnabled(): bool
{
    return (bool)getSettingValue('bot_enabled', true);
}

function getBotOffMessage(): string
{
    return (string)getSettingValue('bot_off_message', DEFAULT_SETTINGS['bot_off_message']);
}

function shouldEnforceRequiredChannels(): bool
{
    return (bool)getSettingValue('force_subscription', false);
}

function getRequiredChannels(): array
{
    $channels = getSettingValue('required_channels', []);

    return is_array($channels) ? array_values($channels) : [];
}


function getNotificationSettings(): array
{
    $defaults = [
        'new_user' => true,
        'card_info' => true,
        'force_sub' => true,
        'courses' => true,
        'lessons' => true,
        'tests' => true,
        'admins' => true,
        'settings' => true,
        'broadcast' => true,
    ];

    $saved = getSettingValue('notifications', []);

    if (!is_array($saved)) {
        $saved = [];
    }

    return array_merge($defaults, $saved);
}

function saveNotificationSettings(array $notifications): bool
{
    updateSetting('notifications', $notifications);
    return true;
}

function isNotificationEnabled(string $key): bool
{
    $notifications = getNotificationSettings();
    return !empty($notifications[$key]);
}

function toggleNotification(string $key): bool
{
    $notifications = getNotificationSettings();

    if (!array_key_exists($key, $notifications)) {
        return false;
    }

    $notifications[$key] = !$notifications[$key];
    saveNotificationSettings($notifications);

    return (bool)$notifications[$key];
}

function buildAdminNotificationText($viewerUid, string $section, string $action, string $actorName, string $actorId, string $details = ''): string
{
    $text = t($viewerUid, 'notification_title_text') . "

";
    $text .= '📂 ' . t($viewerUid, 'notification_section_label') . ': ' . $section . "
";
    $text .= '🛠 ' . t($viewerUid, 'notification_action_label') . ': ' . $action . "
";
    $text .= '👤 ' . t($viewerUid, 'notification_by_label') . ': ' . $actorName . "
";
    $text .= '🆔 ID: ' . $actorId . "
";

    if ($details !== '') {
        $text .= '📌 ' . t($viewerUid, 'notification_details_label') . ': ' . $details . "
";
    }

    $text .= '⏰ ' . t($viewerUid, 'notification_date_label') . ': ' . date('Y-m-d H:i:s');

    return $text;
}

function notifyAdminsEvent(string $categoryKey, string $sectionKey, string $actionKey, string $details = '', ?string $actorName = null, ?string $actorId = null): bool
{
    global $uid;

    if (!isNotificationEnabled($categoryKey)) {
        return false;
    }

    $admins = getAdmins();

    if ($actorName === null || $actorId === null) {
        $currentId = $actorId !== null ? (string)$actorId : (string)($uid ?? '');
        $actorUser = $currentId !== '' && function_exists('getUser') ? getUser($currentId) : [];

        if ($actorName === null) {
            $actorName = !empty($actorUser['name']) ? (string)$actorUser['name'] : 'System';
        }

        if ($actorId === null) {
            $actorId = $currentId !== '' ? $currentId : '0';
        }
    }

    foreach ($admins as $admin_id) {
        if ((string)$admin_id === (string)$actorId) {
            continue;
        }

        $text = buildAdminNotificationText(
            $admin_id,
            t($admin_id, $sectionKey),
            t($admin_id, $actionKey),
            (string)$actorName,
            (string)$actorId,
            (string)$details
        );

        sendMessage($admin_id, $text);
    }

    return true;
}

if (!function_exists('sendDocumentFile')) {
    function sendDocumentFile($chatId, string $filePath, string $caption = '', array $options = []): ?array
    {
        if (!defined('BOT_TOKEN') || (string)BOT_TOKEN === '') {
            if (function_exists('botLog')) {
                botLog('error', 'BOT_TOKEN is not configured', ['method' => 'sendDocumentFile']);
            }
            return null;
        }

        if (!is_file($filePath)) {
            if (function_exists('botLog')) {
                botLog('error', 'Document file not found', [
                    'method' => 'sendDocumentFile',
                    'file' => $filePath,
                ]);
            }
            return null;
        }

        $url = 'https://api.telegram.org/bot' . BOT_TOKEN . '/sendDocument';

        $postFields = [
            'chat_id' => (string)$chatId,
            'document' => new CURLFile($filePath),
        ];

        if ($caption !== '') {
            $postFields['caption'] = $caption;
            $postFields['parse_mode'] = isset($options['parse_mode']) ? (string)$options['parse_mode'] : 'HTML';
        }

        foreach ($options as $key => $value) {
            if ($key === 'parse_mode' && $caption !== '') {
                continue;
            }

            $postFields[$key] = is_array($value) || is_object($value)
                ? json_encode($value)
                : $value;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $error !== '') {
            if (function_exists('botLog')) {
                botLog('error', 'Telegram sendDocumentFile failed', [
                    'error' => $error,
                    'file' => basename($filePath),
                ]);
            }
            return null;
        }

        $decoded = json_decode((string)$response, true);

        if (!is_array($decoded)) {
            if (function_exists('botLog')) {
                botLog('error', 'Telegram sendDocumentFile invalid response', [
                    'response' => mb_substr((string)$response, 0, 500),
                ]);
            }
            return null;
        }

        return $decoded;
    }
}