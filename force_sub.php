<?php

function getForceSubFile()
{
    return DATA_PATH . '/force_sub.json';
}

function getForceSubDefault()
{
    return [
        'enabled' => false,
        'channels' => [],
        'links' => []
    ];
}

function getForceSubConfig()
{
    $file = getForceSubFile();

    if (!file_exists($file)) {
        return getForceSubDefault();
    }

    $raw = file_get_contents($file);
    if ($raw === false) {
        return getForceSubDefault();
    }

    $data = json_decode((string)$raw, true);

    if (!is_array($data)) {
        return getForceSubDefault();
    }

    if (!isset($data['enabled'])) {
        $data['enabled'] = false;
    }

    if (!isset($data['channels']) || !is_array($data['channels'])) {
        $data['channels'] = [];
    }

    if (!isset($data['links']) || !is_array($data['links'])) {
        $data['links'] = [];
    }

    return array_merge(getForceSubDefault(), $data);
}

function saveForceSubConfig($data)
{
    $payload = array_merge(getForceSubDefault(), is_array($data) ? $data : []);

    return (bool)file_put_contents(
        getForceSubFile(),
        json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

function isForceSubEnabled()
{
    $config = getForceSubConfig();
    return !empty($config['enabled']);
}

function setForceSubEnabled($enabled)
{
    $config = getForceSubConfig();
    $config['enabled'] = (bool)$enabled;
    return saveForceSubConfig($config);
}

function getForceSubChannels()
{
    $config = getForceSubConfig();
    return $config['channels'];
}

function saveForceSubChannels($channels)
{
    $config = getForceSubConfig();
    $config['channels'] = array_values($channels);
    return saveForceSubConfig($config);
}

function createForceSubId()
{
    return time() . rand(1000, 9999);
}

function getBotIdCached()
{
    static $botId = null;

    if ($botId !== null) {
        return $botId;
    }

    $me = bot('getMe');
    $botId = isset($me['result']['id']) ? $me['result']['id'] : null;

    return $botId;
}

function isBotAdminInForceSubChat($chatId)
{
    $botId = getBotIdCached();

    if (!$botId) {
        return false;
    }

    $member = bot('getChatMember', [
        'chat_id' => $chatId,
        'user_id' => $botId
    ]);

    $status = isset($member['result']['status']) ? $member['result']['status'] : null;

    return in_array($status, ['administrator', 'creator'], true);
}

function createForceSubInviteLink($chatId)
{
    $result = bot('createChatInviteLink', [
        'chat_id' => $chatId,
        'name' => 'ForceSub ' . date('Y-m-d H:i:s')
    ]);

    if (isset($result['ok']) && $result['ok'] && !empty($result['result']['invite_link'])) {
        return $result['result']['invite_link'];
    }

    $fallback = bot('exportChatInviteLink', [
        'chat_id' => $chatId
    ]);

    if (isset($fallback['ok']) && $fallback['ok'] && !empty($fallback['result'])) {
        return $fallback['result'];
    }

    return '';
}

function addForceSubChannelFromMessage($message)
{
    if (!isset($message->forward_from_chat)) {
        return 'invalid_forward';
    }

    $chat = $message->forward_from_chat;
    $chatId = isset($chat->id) ? $chat->id : null;
    $title = isset($chat->title) ? $chat->title : '';
    $username = isset($chat->username) ? $chat->username : '';

    if (!$chatId) {
        return 'invalid_forward';
    }

    $channels = getForceSubChannels();

    foreach ($channels as $item) {
        if (isset($item['chat_id']) && (string)$item['chat_id'] === (string)$chatId) {
            return 'exists';
        }
    }

    if (!isBotAdminInForceSubChat($chatId)) {
        return 'bot_not_admin';
    }

    $inviteLink = createForceSubInviteLink($chatId);

    if ($inviteLink === '' && $username !== '') {
        $inviteLink = 'https://t.me/' . ltrim((string)$username, '@');
    }

    $channels[] = [
        'id' => createForceSubId(),
        'chat_id' => $chatId,
        'title' => $title,
        'username' => $username,
        'invite_link' => $inviteLink,
        'is_valid' => true,
        'last_error' => '',
        'created_at' => date('Y-m-d H:i:s')
    ];

    saveForceSubChannels($channels);
    return 'ok';
}

function validateForceSubChannel($channel)
{
    $chatId = isset($channel['chat_id']) ? $channel['chat_id'] : null;

    if (!$chatId) {
        $channel['is_valid'] = false;
        $channel['last_error'] = 'invalid_chat';
        return $channel;
    }

    if (!isBotAdminInForceSubChat($chatId)) {
        $channel['is_valid'] = false;
        $channel['last_error'] = 'bot_not_admin';
        return $channel;
    }

    // Mavjud havola bo'lsa, qayta yaratmaymiz (har safar yangi link yaratish Telegram limitiga uradi)
    $inviteLink = !empty($channel['invite_link']) ? (string)$channel['invite_link'] : '';

    if ($inviteLink === '') {
        $inviteLink = createForceSubInviteLink($chatId);
    }

    if ($inviteLink === '' && !empty($channel['username'])) {
        $inviteLink = 'https://t.me/' . ltrim((string)$channel['username'], '@');
    }

    $channel['invite_link'] = $inviteLink;
    $channel['is_valid'] = ($inviteLink !== '' || !empty($channel['username']));
    $channel['last_error'] = $channel['is_valid'] ? '' : 'invite_link_error';

    return $channel;
}

function refreshForceSubChannels()
{
    $channels = getForceSubChannels();
    $updated = [];

    foreach ($channels as $channel) {
        $updated[] = validateForceSubChannel($channel);
    }

    $config = getForceSubConfig();
    $config['channels'] = array_values($updated);
    $config['checked_at'] = time();
    saveForceSubConfig($config);

    return $updated;
}

const FORCE_SUB_CHECK_TTL = 600; // soniya: kanallar holatini qayta tekshirish oralig'i

function getHealthyForceSubChannels()
{
    // Bitta so'rov ichida bir marta hisoblaymiz
    static $requestCache = null;

    if ($requestCache !== null) {
        return $requestCache;
    }

    $config = getForceSubConfig();
    $checkedAt = isset($config['checked_at']) ? (int)$config['checked_at'] : 0;

    if ($checkedAt > 0 && (time() - $checkedAt) < FORCE_SUB_CHECK_TTL) {
        $channels = $config['channels'];
    } else {
        $channels = refreshForceSubChannels();
    }

    $healthy = [];

    foreach ($channels as $channel) {
        if (!empty($channel['is_valid'])) {
            $healthy[] = $channel;
        }
    }

    $requestCache = $healthy;

    return $healthy;
}

function removeForceSubChannel($id)
{
    $channels = getForceSubChannels();
    $newChannels = [];

    foreach ($channels as $channel) {
        if ((string)($channel['id'] ?? '') !== (string)$id) {
            $newChannels[] = $channel;
        }
    }

    return saveForceSubChannels($newChannels);
}

function isUserSubscribedToForceSubChannel($uid, $channel)
{
    $chatId = isset($channel['chat_id']) ? $channel['chat_id'] : null;

    if (!$chatId) {
        return false;
    }

    $member = bot('getChatMember', [
        'chat_id' => $chatId,
        'user_id' => $uid
    ]);

    $status = isset($member['result']['status']) ? $member['result']['status'] : null;

    return in_array($status, ['creator', 'administrator', 'member', 'restricted'], true);
}

function isUserFullySubscribedToForceSub($uid)
{
    $channels = getHealthyForceSubChannels();

    if (empty($channels)) {
        return true;
    }

    foreach ($channels as $channel) {
        if (!isUserSubscribedToForceSubChannel($uid, $channel)) {
            return false;
        }
    }

    return true;
}

function shouldForceSubForUser($uid)
{
    if (!$uid) {
        return false;
    }

    if (function_exists('isAdmin') && isAdmin($uid)) {
        return false;
    }

    if (!isForceSubEnabled()) {
        return false;
    }

    $healthy = getHealthyForceSubChannels();
    return !empty($healthy);
}

function sendForceSubPage($chat_id, $uid)
{
    $channels = getHealthyForceSubChannels();
    $links = getForceSubLinks();

    if (empty($channels) && empty($links)) {
        return false;
    }

    $text = t($uid, 'force_sub_join_text') . "\n\n";
    $inline = [];

    if (!empty($channels)) {
        foreach ($channels as $index => $channel) {
            $title = !empty($channel['title']) ? $channel['title'] : t($uid, 'force_sub_channel_line') . ' ' . ($index + 1);
            $link = !empty($channel['invite_link']) ? $channel['invite_link'] : '';

            $text .= ($index + 1) . '. ' . $title . "\n";

            if ($link !== '') {
                $inline[] = [[
                    'text' => '📢 ' . $title,
                    'url' => $link
                ]];
            }
        }
    }

    if (!empty($links)) {
        $text .= "\n" . t($uid, 'force_sub_links_label') . ":\n";

        foreach ($links as $index => $link) {
            $title = !empty($link['title']) ? $link['title'] : ('Link ' . ($index + 1));
            $url = !empty($link['url']) ? $link['url'] : '';

            $text .= ($index + 1) . '. ' . $title . "\n";

            if ($url !== '') {
                $inline[] = [[
                    'text' => '🔗 ' . $title,
                    'url' => $url
                ]];
            }
        }
    }

    $inline[] = [[
        'text' => t($uid, 'force_sub_check_button'),
        'callback_data' => 'force_sub_check'
    ]];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);

    return true;
}

function enforceForceSub($chat_id, $uid)
{
    if (!shouldForceSubForUser($uid)) {
        return false;
    }

    if (isUserFullySubscribedToForceSub($uid)) {
        return false;
    }

    sendForceSubPage($chat_id, $uid);
    return true;
}
function getForceSubLinks()
{
    $config = getForceSubConfig();
    return isset($config['links']) && is_array($config['links']) ? $config['links'] : [];
}

function saveForceSubLinks($links)
{
    $config = getForceSubConfig();
    $config['links'] = array_values($links);
    return saveForceSubConfig($config);
}

function addForceSubLink($title, $url)
{
    $links = getForceSubLinks();

    $links[] = [
        'id' => createForceSubId(),
        'title' => trim((string)$title),
        'url' => trim((string)$url),
        'created_at' => date('Y-m-d H:i:s')
    ];

    return saveForceSubLinks($links);
}

function removeForceSubLink($id)
{
    $links = getForceSubLinks();
    $newLinks = [];

    foreach ($links as $link) {
        if ((string)($link['id'] ?? '') !== (string)$id) {
            $newLinks[] = $link;
        }
    }

    return saveForceSubLinks($newLinks);
}