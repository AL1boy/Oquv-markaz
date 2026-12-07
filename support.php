<?php

declare(strict_types=1);

function getSupportDir(): string
{
    return DATA_PATH . '/support';
}

function getSupportFile($support_id): string
{
    return getSupportDir() . '/' . $support_id . '.json';
}

function ensureSupportDirectory(): void
{
    if (!is_dir(getSupportDir())) {
        mkdir(getSupportDir(), 0777, true);
    }
}

function createSupportId(): string
{
    return (string)(time() . random_int(1000, 9999));
}

function supportRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);

    if (!is_array($data)) {
        $data = [];
    }

    $data['id'] = (string)($row['id'] ?? ($data['id'] ?? ''));
    $data['user_id'] = (string)($row['user_id'] ?? ($data['user_id'] ?? ''));
    $data['status'] = (string)($row['status'] ?? ($data['status'] ?? 'open'));
    $data['taken_by'] = $row['taken_by'] ?? ($data['taken_by'] ?? null);
    $data['created_at'] = $row['created_at'] ?? ($data['created_at'] ?? null);
    $data['answered_at'] = $row['answered_at'] ?? ($data['answered_at'] ?? null);

    return $data;
}

function createSupportRequest($user_id): array
{
    $support_id = createSupportId();
    $data = [
        'id' => $support_id,
        'user_id' => (string)$user_id,
        'status' => 'open',
        'taken_by' => null,
        'created_at' => date('Y-m-d H:i:s'),
        'answered_at' => null,
    ];

    saveSupportRequest($support_id, $data);

    return getSupportRequest($support_id);
}

function getSupportRequest($support_id): array
{
    $row = dbFetchOne('SELECT * FROM support_requests WHERE id = :id LIMIT 1', [
        'id' => (string)$support_id,
    ]);

    if (empty($row)) {
        return [];
    }

    return supportRowToArray($row);
}

function saveSupportRequest($support_id, $data): bool
{
    $payload = is_array($data) ? $data : [];
    $payload['id'] = (string)$support_id;
    $payload['user_id'] = isset($payload['user_id']) ? (string)$payload['user_id'] : '';
    $payload['status'] = isset($payload['status']) ? (string)$payload['status'] : 'open';
    $payload['taken_by'] = isset($payload['taken_by']) && $payload['taken_by'] !== '' ? (string)$payload['taken_by'] : null;
    $payload['created_at'] = $payload['created_at'] ?? date('Y-m-d H:i:s');
    $payload['answered_at'] = $payload['answered_at'] ?? null;

    $extra = $payload;
    unset($extra['id'], $extra['user_id'], $extra['status'], $extra['taken_by'], $extra['created_at'], $extra['answered_at']);

    return dbExecute(
        'INSERT INTO support_requests (id, user_id, status, taken_by, created_at, answered_at, data_json)
         VALUES (:id, :user_id, :status, :taken_by, :created_at, :answered_at, :data_json)
         ON DUPLICATE KEY UPDATE
            user_id = VALUES(user_id),
            status = VALUES(status),
            taken_by = VALUES(taken_by),
            created_at = VALUES(created_at),
            answered_at = VALUES(answered_at),
            data_json = VALUES(data_json)',
        [
            'id' => (string)$support_id,
            'user_id' => $payload['user_id'],
            'status' => $payload['status'],
            'taken_by' => $payload['taken_by'],
            'created_at' => $payload['created_at'],
            'answered_at' => $payload['answered_at'],
            'data_json' => dbJsonEncode($extra),
        ]
    );
}

function lockSupportForReply($support_id, $admin_id): string
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $row = dbFetchOne(
            'SELECT * FROM support_requests WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => (string)$support_id]
        );

        if (empty($row)) {
            $pdo->rollBack();
            return 'not_found';
        }

        $request = supportRowToArray($row);

        if (($request['status'] ?? '') === 'closed') {
            $pdo->rollBack();
            return 'closed';
        }

        if (!empty($request['taken_by']) && (string)$request['taken_by'] !== (string)$admin_id) {
            $pdo->rollBack();
            return 'taken_by_other';
        }

        if (empty($request['taken_by'])) {
            $request['taken_by'] = (string)$admin_id;
            $request['status'] = 'taken';
            saveSupportRequest($support_id, $request);
        }

        $pdo->commit();

        return 'ok';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        botLog('error', 'lockSupportForReply failed', [
            'support_id' => (string)$support_id,
            'admin_id' => (string)$admin_id,
            'error' => $e->getMessage(),
        ]);

        return 'not_found';
    }
}

function canReplyToSupport($support_id, $admin_id): bool
{
    $request = getSupportRequest($support_id);

    if (empty($request)) {
        return false;
    }

    if (($request['status'] ?? '') === 'closed') {
        return false;
    }

    return !empty($request['taken_by']) && (string)$request['taken_by'] === (string)$admin_id;
}

function closeSupportRequest($support_id): bool
{
    $request = getSupportRequest($support_id);

    if (empty($request)) {
        return false;
    }

    $request['status'] = 'closed';
    $request['answered_at'] = date('Y-m-d H:i:s');

    return saveSupportRequest($support_id, $request);
}
