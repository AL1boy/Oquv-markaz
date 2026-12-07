<?php

function handleJoinRequest($join_request)
{
    if (!$join_request) {
        return false;
    }

    $user_id = isset($join_request->from->id) ? $join_request->from->id : null;
    $channel_id = isset($join_request->chat->id) ? $join_request->chat->id : null;

    if (!$user_id || !$channel_id) {
        return false;
    }

    $user = getUser($user_id);

    if (empty($user)) {
        bot('declineChatJoinRequest', [
            'chat_id' => $channel_id,
            'user_id' => $user_id
        ]);
        return true;
    }

    // Foydalanuvchi sotib olgan BARCHA kurslar ichidan shu kanalga mos keladigani qidiriladi
    // (avval faqat current_course_id tekshirilardi, bu ikkinchi kurs kanaliga kirishga yo'l qo'ymasdi)
    $purchased = isset($user['purchased_courses']) && is_array($user['purchased_courses'])
        ? array_map('strval', $user['purchased_courses'])
        : [];

    $allowed = false;

    foreach ($purchased as $courseId) {
        $course = getCourse($courseId);

        if (empty($course)) {
            continue;
        }

        $courseChannelId = isset($course['channel_id']) ? $course['channel_id'] : null;

        if ($courseChannelId !== null && (string)$courseChannelId === (string)$channel_id) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed) {
        bot('declineChatJoinRequest', [
            'chat_id' => $channel_id,
            'user_id' => $user_id
        ]);
        return true;
    }

    $result = bot('approveChatJoinRequest', [
        'chat_id' => $channel_id,
        'user_id' => $user_id
    ]);

    if (isset($result['ok']) && $result['ok']) {
        sendMessage($user_id, "✅ Kanalga qo'shilishingiz tasdiqlandi.");
        return true;
    }

    botLog('error', 'Join request approve failed', [
        'user_id' => $user_id,
        'channel_id' => $channel_id,
        'response' => $result
    ]);

    return true;
}