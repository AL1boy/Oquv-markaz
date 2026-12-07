<?php

declare(strict_types=1);

function getPaymentFile($payment_id): string
{
    return PAYMENTS_PATH . '/' . $payment_id . '.json';
}

function createPaymentId(): string
{
    return (string)(time() . random_int(1000, 9999));
}

function normalizePaymentRecord(array $payment): array
{
    $defaults = [
        'id' => null,
        'user_id' => null,
        'user_name' => '',
        'username' => '',
        'course_id' => null,
        'course_name_uz' => '',
        'course_name_uz_cyrl' => '',
        'price' => '',
        'check_file_id' => null,
        'check_file_unique_id' => null,
        'status' => PAYMENT_STATUS_PENDING,
        'approved_by' => null,
        'rejected_by' => null,
        'created_at' => date('Y-m-d H:i:s'),
        'approved_at' => null,
        'rejected_at' => null,
    ];

    $data = array_merge($defaults, $payment);
    foreach (['id', 'user_id', 'course_id', 'approved_by', 'rejected_by'] as $field) {
        if ($data[$field] !== null && $data[$field] !== '') {
            $data[$field] = (string)$data[$field];
        } else {
            $data[$field] = null;
        }
    }

    foreach (['user_name', 'username', 'course_name_uz', 'course_name_uz_cyrl', 'price'] as $field) {
        $data[$field] = (string)$data[$field];
    }

    $data['check_file_id'] = $data['check_file_id'] !== null && $data['check_file_id'] !== '' ? (string)$data['check_file_id'] : null;
    $data['check_file_unique_id'] = $data['check_file_unique_id'] !== null && $data['check_file_unique_id'] !== '' ? (string)$data['check_file_unique_id'] : null;
    $data['status'] = (string)$data['status'];
    $data['created_at'] = $data['created_at'] ?: date('Y-m-d H:i:s');

    return $data;
}

function paymentRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);
    if (!is_array($data)) {
        $data = [];
    }

    foreach ([
        'id', 'user_id', 'user_name', 'username', 'course_id', 'course_name_uz',
        'course_name_uz_cyrl', 'price', 'check_file_id', 'check_file_unique_id',
        'status', 'approved_by', 'rejected_by', 'created_at', 'approved_at', 'rejected_at'
    ] as $field) {
        if (array_key_exists($field, $row)) {
            $data[$field] = $row[$field];
        }
    }

    return normalizePaymentRecord($data);
}

function savePayment($payment_id, $data): bool
{
    $paymentId = (string)$payment_id;
    $payment = normalizePaymentRecord(array_merge(is_array($data) ? $data : [], ['id' => $paymentId]));
    $payload = $payment;
    unset(
        $payload['id'],
        $payload['user_id'],
        $payload['user_name'],
        $payload['username'],
        $payload['course_id'],
        $payload['course_name_uz'],
        $payload['course_name_uz_cyrl'],
        $payload['price'],
        $payload['check_file_id'],
        $payload['check_file_unique_id'],
        $payload['status'],
        $payload['approved_by'],
        $payload['rejected_by'],
        $payload['created_at'],
        $payload['approved_at'],
        $payload['rejected_at']
    );

    return dbExecute(
        'INSERT INTO payments (
            id, user_id, user_name, username, course_id, course_name_uz, course_name_uz_cyrl,
            price, check_file_id, check_file_unique_id, status, approved_by, rejected_by,
            created_at, approved_at, rejected_at, data_json
        ) VALUES (
            :id, :user_id, :user_name, :username, :course_id, :course_name_uz, :course_name_uz_cyrl,
            :price, :check_file_id, :check_file_unique_id, :status, :approved_by, :rejected_by,
            :created_at, :approved_at, :rejected_at, :data_json
        ) ON DUPLICATE KEY UPDATE
            user_id = VALUES(user_id),
            user_name = VALUES(user_name),
            username = VALUES(username),
            course_id = VALUES(course_id),
            course_name_uz = VALUES(course_name_uz),
            course_name_uz_cyrl = VALUES(course_name_uz_cyrl),
            price = VALUES(price),
            check_file_id = VALUES(check_file_id),
            check_file_unique_id = VALUES(check_file_unique_id),
            status = VALUES(status),
            approved_by = VALUES(approved_by),
            rejected_by = VALUES(rejected_by),
            created_at = VALUES(created_at),
            approved_at = VALUES(approved_at),
            rejected_at = VALUES(rejected_at),
            data_json = VALUES(data_json)',
        [
            'id' => $paymentId,
            'user_id' => $payment['user_id'],
            'user_name' => $payment['user_name'],
            'username' => $payment['username'],
            'course_id' => $payment['course_id'],
            'course_name_uz' => $payment['course_name_uz'],
            'course_name_uz_cyrl' => $payment['course_name_uz_cyrl'],
            'price' => $payment['price'],
            'check_file_id' => $payment['check_file_id'],
            'check_file_unique_id' => $payment['check_file_unique_id'],
            'status' => $payment['status'],
            'approved_by' => $payment['approved_by'],
            'rejected_by' => $payment['rejected_by'],
            'created_at' => $payment['created_at'],
            'approved_at' => $payment['approved_at'],
            'rejected_at' => $payment['rejected_at'],
            'data_json' => dbJsonEncode($payload),
        ]
    );
}

function getPayment($payment_id): array
{
    $row = dbFetchOne('SELECT * FROM payments WHERE id = :id LIMIT 1', ['id' => (string)$payment_id]);

    if (empty($row)) {
        return [];
    }

    return paymentRowToArray($row);
}

function getAllPayments(): array
{
    $rows = dbFetchAllRows('SELECT * FROM payments ORDER BY created_at DESC, id DESC');
    $items = [];

    foreach ($rows as $row) {
        $items[] = paymentRowToArray($row);
    }

    return $items;
}

function getPaymentsByStatus($status): array
{
    $rows = dbFetchAllRows(
        'SELECT * FROM payments WHERE status = :status ORDER BY created_at DESC, id DESC',
        ['status' => (string)$status]
    );

    $items = [];
    foreach ($rows as $row) {
        $items[] = paymentRowToArray($row);
    }

    return $items;
}

function createPayment($uid, $course_id, $check_file_id, $check_file_unique_id = null): array
{
    $user = getUser($uid);
    $course = getCourse($course_id);

    if (empty($user) || empty($course)) {
        return [];
    }

    $payment_id = createPaymentId();

    $payment = [
        'id' => $payment_id,
        'user_id' => (string)$uid,
        'user_name' => $user['name'] ?? '',
        'username' => $user['username'] ?? '',
        'course_id' => (string)$course_id,
        'course_name_uz' => $course['name_uz'] ?? '',
        'course_name_uz_cyrl' => $course['name_uz_cyrl'] ?? '',
        'price' => $course['price'] ?? '',
        'check_file_id' => $check_file_id,
        'check_file_unique_id' => $check_file_unique_id,
        'status' => PAYMENT_STATUS_PENDING,
        'approved_by' => null,
        'rejected_by' => null,
        'created_at' => date('Y-m-d H:i:s'),
        'approved_at' => null,
        'rejected_at' => null,
    ];

    savePayment($payment_id, $payment);
    incrementPaymentStats();

    return getPayment($payment_id);
}

function approvePaymentAndActivateCourse($payment_id, $admin_id): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $row = dbFetchOne('SELECT * FROM payments WHERE id = :id LIMIT 1 FOR UPDATE', ['id' => (string)$payment_id]);

        if (empty($row)) {
            $pdo->rollBack();
            return false;
        }

        $payment = paymentRowToArray($row);

        if (($payment['status'] ?? '') !== PAYMENT_STATUS_PENDING) {
            $pdo->rollBack();
            return false;
        }

        $payment['status'] = PAYMENT_STATUS_APPROVED;
        $payment['approved_by'] = (string)$admin_id;
        $payment['approved_at'] = date('Y-m-d H:i:s');

        if (!savePayment($payment_id, $payment)) {
            $pdo->rollBack();
            return false;
        }

        $uid = $payment['user_id'] ?? null;
        $course_id = $payment['course_id'] ?? null;

        if (!$uid || !$course_id) {
            $pdo->rollBack();
            return false;
        }

        addPurchasedCourse($uid, $course_id);
        setCurrentCourse($uid, $course_id);

        $firstLesson = getFirstLessonByCourse($course_id);
        if (!empty($firstLesson['id'])) {
            setLastLessonId($uid, $firstLesson['id']);
        }

        recountPaymentStats();
        $pdo->commit();

        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        botLog('error', 'approvePaymentAndActivateCourse failed', [
            'payment_id' => (string)$payment_id,
            'admin_id' => (string)$admin_id,
            'error' => $e->getMessage(),
        ]);

        return false;
    }
}

function rejectPayment($payment_id, $admin_id): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $row = dbFetchOne('SELECT * FROM payments WHERE id = :id LIMIT 1 FOR UPDATE', ['id' => (string)$payment_id]);

        if (empty($row)) {
            $pdo->rollBack();
            return false;
        }

        $payment = paymentRowToArray($row);

        if (($payment['status'] ?? '') !== PAYMENT_STATUS_PENDING) {
            $pdo->rollBack();
            return false;
        }

        $payment['status'] = PAYMENT_STATUS_REJECTED;
        $payment['rejected_by'] = (string)$admin_id;
        $payment['rejected_at'] = date('Y-m-d H:i:s');

        if (!savePayment($payment_id, $payment)) {
            $pdo->rollBack();
            return false;
        }

        recountPaymentStats();
        $pdo->commit();

        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        botLog('error', 'rejectPayment failed', [
            'payment_id' => (string)$payment_id,
            'admin_id' => (string)$admin_id,
            'error' => $e->getMessage(),
        ]);

        return false;
    }
}

function incrementPaymentStats(): void
{
    recountPaymentStats();
}

function recountPaymentStats(): void
{
    $stats = getStats();
    $stats['payments_pending'] = (int)dbScalar(
        'SELECT COUNT(*) FROM payments WHERE status = :status',
        ['status' => PAYMENT_STATUS_PENDING],
        0
    );
    $stats['payments_approved'] = (int)dbScalar(
        'SELECT COUNT(*) FROM payments WHERE status = :status',
        ['status' => PAYMENT_STATUS_APPROVED],
        0
    );
    $stats['payments_rejected'] = (int)dbScalar(
        'SELECT COUNT(*) FROM payments WHERE status = :status',
        ['status' => PAYMENT_STATUS_REJECTED],
        0
    );

    saveStats($stats);
}
