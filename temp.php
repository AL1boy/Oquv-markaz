<?php

declare(strict_types=1);

function getTempFile($uid): string
{
    return TEMP_PATH . '/' . $uid . '.json';
}

function getTemp($uid): array
{
    $row = dbFetchOne('SELECT data_json FROM temp_data WHERE user_id = :user_id LIMIT 1', [
        'user_id' => (string)$uid,
    ]);

    if (empty($row)) {
        return [];
    }

    $data = dbJsonDecode($row['data_json'] ?? null, []);

    return is_array($data) ? $data : [];
}

function saveTemp($uid, $data): bool
{
    $payload = is_array($data) ? $data : [];
    $now = date('Y-m-d H:i:s');

    return dbExecute(
        'INSERT INTO temp_data (user_id, data_json, created_at, updated_at)
         VALUES (:user_id, :data_json, :created_at, :updated_at)
         ON DUPLICATE KEY UPDATE data_json = VALUES(data_json), updated_at = VALUES(updated_at)',
        [
            'user_id' => (string)$uid,
            'data_json' => dbJsonEncode($payload),
            'created_at' => $now,
            'updated_at' => $now,
        ]
    );
}

function clearTemp($uid): bool
{
    return dbExecute('DELETE FROM temp_data WHERE user_id = :user_id', [
        'user_id' => (string)$uid,
    ]);
}
