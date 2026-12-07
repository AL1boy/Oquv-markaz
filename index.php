<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Tashkent');

require_once __DIR__ . '/config.php';


function requestHeaderValue(string $name): ?string
{
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    $value = $_SERVER[$serverKey] ?? null;

    if ($value === null || $value === '') {
        return null;
    }

    return (string)$value;
}

if (PHP_SAPI !== 'cli' && TELEGRAM_WEBHOOK_SECRET !== '') {
    $secret = requestHeaderValue('X-Telegram-Bot-Api-Secret-Token');

    if ($secret === null || !hash_equals(TELEGRAM_WEBHOOK_SECRET, $secret)) {
        http_response_code(403);
        exit;
    }
}


ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(APP_DEBUG ? E_ALL : 0);

function dbg(string $text, array $context = []): void
{
    if (!APP_DEBUG) {
        return;
    }

    $line = '[' . date('Y-m-d H:i:s') . '] ' . $text;

    if (!empty($context)) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    $line .= PHP_EOL;

    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0777, true);
    }

    file_put_contents(__DIR__ . '/logs/bot.log', $line, FILE_APPEND);
}

try {
    require_once __DIR__ . '/functions.php';

    ensureProjectDirectories();
    ensureProjectFiles();

    $raw = file_get_contents('php://input');
    $update = json_decode((string)$raw);

    if (!$update) {
        dbg('invalid update');
        exit;
    }

    $message = $update->message ?? null;
    $callback = $update->callback_query ?? null;
    $join_request = $update->chat_join_request ?? null;

    $text = $message->text ?? null;
    $cid = $message->chat->id ?? ($callback->message->chat->id ?? null);
    $uid = $message->from->id ?? ($callback->from->id ?? ($join_request->from->id ?? null));
    $name = $message->from->first_name ?? ($callback->from->first_name ?? ($join_request->from->first_name ?? null));
    $username = $message->from->username ?? ($callback->from->username ?? ($join_request->from->username ?? null));

    if (APP_LOG_UPDATES) {
        dbg('update received', [
            'uid' => $uid,
            'cid' => $cid,
            'has_message' => $message !== null,
            'has_callback' => $callback !== null,
            'has_join_request' => $join_request !== null,
        ]);
    }
    
    require_once __DIR__ . '/systems/rate_limit.php';

if (!applyRateLimit($update)) {
    exit;
}
    require_once __DIR__ . '/systems/force_sub.php';
    require_once __DIR__ . '/systems/users.php';
    require_once __DIR__ . '/systems/step.php';
    require_once __DIR__ . '/systems/temp.php';
    require_once __DIR__ . '/systems/courses.php';
    require_once __DIR__ . '/systems/lessons.php';
    require_once __DIR__ . '/systems/payments.php';
    require_once __DIR__ . '/systems/tests.php';
    require_once __DIR__ . '/modules/joinrequest.php';
    require_once __DIR__ . '/handlers/user.php';
    require_once __DIR__ . '/handlers/admin.php';
    require_once __DIR__ . '/handlers/callback.php';
    require_once __DIR__ . '/systems/support.php';

    if ($uid) {
        ensureUserExists((string)$uid, [
            'name' => $name,
            'username' => $username,
        ]);
    }

    $GLOBALS['update'] = $update;
    $GLOBALS['message'] = $message;
    $GLOBALS['callback'] = $callback;
    $GLOBALS['join_request'] = $join_request;
    $GLOBALS['uid'] = $uid;
    $GLOBALS['cid'] = $cid;
    $GLOBALS['text'] = $text;
    $GLOBALS['name'] = $name;
    $GLOBALS['username'] = $username;

    $user = $uid ? getUser((string)$uid) : [];
    $step = $uid ? getUserStep((string)$uid) : 'none';

    $GLOBALS['user'] = $user;
    $GLOBALS['step'] = $step;

    if ($uid && !isAdmin((string)$uid) && !isBotEnabled()) {
        if ($cid) {
            sendMessage($cid, escapeHtml(getBotOffMessage()));
        }
        exit;
    }

    if ($join_request) {
        handleJoinRequest($join_request);
        exit;
    }

    if ($callback) {
        if (handleCallbackQuery() === true) {
            exit;
        }
    }

    if ($uid && $cid) {
        if (handleAdminMessage($text, $step) === true) {
            exit;
        }

        handleUserMessage($text, $step);
    }
} catch (Throwable $e) {
    botLog('error', 'Unhandled exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    if (APP_DEBUG) {
        throw $e;
    }
}
