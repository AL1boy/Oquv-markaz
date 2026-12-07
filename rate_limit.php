<?php

declare(strict_types=1);

function extractRateLimitContext(object $update): array
{
    $message = $update->message ?? null;
    $callback = $update->callback_query ?? null;
    $joinRequest = $update->chat_join_request ?? null;

    $userId = null;
    $chatId = null;
    $callbackId = null;
    $text = null;
    $type = 'other';

    if ($callback) {
        $type = 'callback';
        $userId = isset($callback->from->id) ? (string)$callback->from->id : null;
        $chatId = isset($callback->message->chat->id) ? (string)$callback->message->chat->id : null;
        $callbackId = isset($callback->id) ? (string)$callback->id : null;
        $text = isset($callback->data) ? (string)$callback->data : null;
    } elseif ($message) {
        $type = 'message';
        $userId = isset($message->from->id) ? (string)$message->from->id : null;
        $chatId = isset($message->chat->id) ? (string)$message->chat->id : null;
        $text = isset($message->text) ? (string)$message->text : (isset($message->caption) ? (string)$message->caption : null);
    } elseif ($joinRequest) {
        $type = 'join_request';
        $userId = isset($joinRequest->from->id) ? (string)$joinRequest->from->id : null;
        $chatId = isset($joinRequest->chat->id) ? (string)$joinRequest->chat->id : null;
    }

    return [
        'user_id' => $userId,
        'chat_id' => $chatId,
        'callback_id' => $callbackId,
        'text' => $text,
        'type' => $type,
    ];
}

function isRateLimitAdmin(string $userId): bool
{
    if ($userId === '') {
        return false;
    }

    if ((string)MAIN_ADMIN_ID !== '' && $userId === (string)MAIN_ADMIN_ID) {
        return true;
    }

    return function_exists('isAdmin') && isAdmin($userId);
}

function shouldApplyHeavyLimit(array $context): bool
{
    $text = mb_strtolower(trim((string)($context['text'] ?? '')));
    $type = (string)($context['type'] ?? 'other');

    if ($type === 'callback') {
        // Faqat og'ir/muhim callback'lar "heavy" limitga tushadi.
        // Test javoblari, kurs ko'rish va boshqa tez-tez bosiladigan tugmalar
        // oddiy global/callback limit bilan cheklanadi.
        $heavyCallbackPrefixes = [
            'buy_course_',
            'approve_payment_',
            'reject_payment_',
            'support_reply_',
            'force_sub_check',
        ];

        foreach ($heavyCallbackPrefixes as $prefix) {
            if (str_starts_with($text, $prefix)) {
                return true;
            }
        }

        return false;
    }

    if ($text === '') {
        return false;
    }

    if (str_starts_with($text, '/start')) {
        return true;
    }

    $heavyKeywords = [
        'support',
        'tolov',
        'to\'lov',
        'payment',
        'kurs',
        'course',
        'test',
        'quiz',
        'оплата',
    ];

    foreach ($heavyKeywords as $keyword) {
        if (str_contains($text, $keyword)) {
            return true;
        }
    }

    return false;
}

function getRateLimitPolicies(array $context): array
{
    $type = (string)($context['type'] ?? 'other');

    $policies = [
        ['scope' => 'global', 'max_hits' => 12, 'window_seconds' => 10, 'block_seconds' => 15],
    ];

    if ($type === 'callback') {
        $policies[] = ['scope' => 'callback', 'max_hits' => 8, 'window_seconds' => 5, 'block_seconds' => 10];
    } elseif ($type === 'message') {
        $policies[] = ['scope' => 'message', 'max_hits' => 6, 'window_seconds' => 5, 'block_seconds' => 10];
    }

    if (shouldApplyHeavyLimit($context)) {
        $policies[] = ['scope' => 'heavy', 'max_hits' => 3, 'window_seconds' => 15, 'block_seconds' => 20];
    }

    return $policies;
}

function hitRateLimit(
    string $userId,
    string $scope,
    int $maxHits,
    int $windowSeconds,
    int $blockSeconds
): array {
    $pdo = db();
    $now = time();

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "SELECT user_id, scope_name, hits, window_started_at, blocked_until, warned_at
             FROM bot_rate_limits
             WHERE user_id = :user_id AND scope_name = :scope_name
             FOR UPDATE"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':scope_name' => $scope,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            $insert = $pdo->prepare(
                "INSERT INTO bot_rate_limits (
                    user_id,
                    scope_name,
                    hits,
                    window_started_at,
                    blocked_until,
                    warned_at
                ) VALUES (
                    :user_id,
                    :scope_name,
                    1,
                    :window_started_at,
                    NULL,
                    NULL
                )"
            );
            $insert->execute([
                ':user_id' => $userId,
                ':scope_name' => $scope,
                ':window_started_at' => $now,
            ]);

            $pdo->commit();

            return [
                'allowed' => true,
                'retry_after' => 0,
                'notify' => false,
            ];
        }

        $hits = (int)($row['hits'] ?? 0);
        $windowStartedAt = (int)($row['window_started_at'] ?? $now);
        $blockedUntil = isset($row['blocked_until']) ? (int)$row['blocked_until'] : null;
        $warnedAt = isset($row['warned_at']) ? (int)$row['warned_at'] : null;

        if ($blockedUntil !== null && $blockedUntil > $now) {
            $notify = $warnedAt === null || ($now - $warnedAt) >= 15;

            if ($notify) {
                $warn = $pdo->prepare(
                    "UPDATE bot_rate_limits
                     SET warned_at = :warned_at
                     WHERE user_id = :user_id AND scope_name = :scope_name"
                );
                $warn->execute([
                    ':warned_at' => $now,
                    ':user_id' => $userId,
                    ':scope_name' => $scope,
                ]);
            }

            $pdo->commit();

            return [
                'allowed' => false,
                'retry_after' => max(1, $blockedUntil - $now),
                'notify' => $notify,
            ];
        }

        if (($now - $windowStartedAt) >= $windowSeconds) {
            $hits = 0;
            $windowStartedAt = $now;
        }

        $hits++;

        if ($hits > $maxHits) {
            $blockedUntil = $now + $blockSeconds;

            $block = $pdo->prepare(
                "UPDATE bot_rate_limits
                 SET hits = :hits,
                     window_started_at = :window_started_at,
                     blocked_until = :blocked_until,
                     warned_at = :warned_at
                 WHERE user_id = :user_id AND scope_name = :scope_name"
            );
            $block->execute([
                ':hits' => $hits,
                ':window_started_at' => $windowStartedAt,
                ':blocked_until' => $blockedUntil,
                ':warned_at' => $now,
                ':user_id' => $userId,
                ':scope_name' => $scope,
            ]);

            $pdo->commit();

            return [
                'allowed' => false,
                'retry_after' => $blockSeconds,
                'notify' => true,
            ];
        }

        $update = $pdo->prepare(
            "UPDATE bot_rate_limits
             SET hits = :hits,
                 window_started_at = :window_started_at,
                 blocked_until = NULL
             WHERE user_id = :user_id AND scope_name = :scope_name"
        );
        $update->execute([
            ':hits' => $hits,
            ':window_started_at' => $windowStartedAt,
            ':user_id' => $userId,
            ':scope_name' => $scope,
        ]);

        $pdo->commit();

        return [
            'allowed' => true,
            'retry_after' => 0,
            'notify' => false,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

function cleanupRateLimits(): void
{
    if (random_int(1, 100) !== 1) {
        return;
    }

    dbExecute(
        "DELETE FROM bot_rate_limits
         WHERE updated_at < (NOW() - INTERVAL 7 DAY)"
    );
}

function notifyRateLimited(array $context, int $retryAfter): void
{
    $callbackId = (string)($context['callback_id'] ?? '');
    $chatId = $context['chat_id'] ?? null;

    if ($callbackId !== '') {
        answerCallback($callbackId, "Juda tez bosyapsiz. {$retryAfter} soniyadan keyin qayta urinib ko'ring.");
        return;
    }

    if ($chatId !== null) {
        sendMessage($chatId, "Juda tez yuboryapsiz. <b>{$retryAfter}</b> soniyadan keyin qayta urinib ko'ring.");
    }
}

function applyRateLimit(object $update): bool
{
    cleanupRateLimits();

    $context = extractRateLimitContext($update);
    $userId = (string)($context['user_id'] ?? '');

    if ($userId === '' || isRateLimitAdmin($userId)) {
        return true;
    }

    foreach (getRateLimitPolicies($context) as $policy) {
        $result = hitRateLimit(
            $userId,
            (string)$policy['scope'],
            (int)$policy['max_hits'],
            (int)$policy['window_seconds'],
            (int)$policy['block_seconds']
        );

        if (!$result['allowed']) {
            botLog('warning', 'Rate limit triggered', [
                'user_id' => $userId,
                'scope' => $policy['scope'],
                'retry_after' => $result['retry_after'],
                'type' => $context['type'],
                'text' => mb_substr((string)($context['text'] ?? ''), 0, 120),
            ]);

            if ($result['notify']) {
                notifyRateLimited($context, (int)$result['retry_after']);
            }

            return false;
        }
    }

    return true;
}