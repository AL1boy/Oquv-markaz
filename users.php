<?php

declare(strict_types=1);

function getUserFile($uid): string
{
    return USERS_PATH . '/' . $uid . '.json';
}

function normalizeUserRecord(array $user): array
{
    $defaults = DEFAULT_USER_DATA + [
        'id' => null,
        'name' => '',
        'username' => '',
        'completed_courses' => [],
        'updated_at' => null,
    ];

    $data = array_merge($defaults, $user);

    foreach (['purchased_courses', 'completed_lessons', 'passed_tests', 'completed_courses'] as $field) {
        if (!isset($data[$field]) || !is_array($data[$field])) {
            $data[$field] = [];
        }

        $data[$field] = array_values(array_unique(array_map('strval', $data[$field])));
    }

    $data['id'] = $data['id'] !== null ? (string)$data['id'] : null;
    $data['name'] = (string)($data['name'] ?? '');
    $data['username'] = (string)($data['username'] ?? '');
    $data['lang'] = $data['lang'] !== null && $data['lang'] !== '' ? (string)$data['lang'] : null;
    $data['role'] = (string)($data['role'] ?? 'user');
    $data['step'] = (string)($data['step'] ?? 'none');
    $data['last_lesson_id'] = $data['last_lesson_id'] !== null && $data['last_lesson_id'] !== '' ? (string)$data['last_lesson_id'] : null;
    $data['current_course_id'] = $data['current_course_id'] !== null && $data['current_course_id'] !== '' ? (string)$data['current_course_id'] : null;
    $data['blocked_until'] = $data['blocked_until'] !== null && $data['blocked_until'] !== '' ? (string)$data['blocked_until'] : null;
    $data['created_at'] = $data['created_at'] ?: date('Y-m-d H:i:s');
    $data['updated_at'] = date('Y-m-d H:i:s');

    return $data;
}

function userRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);

    if (!is_array($data)) {
        $data = [];
    }

    $data['id'] = (string)($row['id'] ?? ($data['id'] ?? ''));
    $data['name'] = (string)($row['name'] ?? ($data['name'] ?? ''));
    $data['username'] = (string)($row['username'] ?? ($data['username'] ?? ''));
    $data['lang'] = $row['lang'] ?? ($data['lang'] ?? null);
    $data['role'] = $row['role'] ?? ($data['role'] ?? 'user');
    $data['step'] = $row['step'] ?? ($data['step'] ?? 'none');
    $data['last_lesson_id'] = $row['last_lesson_id'] ?? ($data['last_lesson_id'] ?? null);
    $data['current_course_id'] = $row['current_course_id'] ?? ($data['current_course_id'] ?? null);
    $data['blocked_until'] = $row['blocked_until'] ?? ($data['blocked_until'] ?? null);
    $data['created_at'] = $row['created_at'] ?? ($data['created_at'] ?? null);
    $data['updated_at'] = $row['updated_at'] ?? ($data['updated_at'] ?? null);
    $data['purchased_courses'] = dbJsonDecode($row['purchased_courses_json'] ?? null, $data['purchased_courses'] ?? []);
    $data['completed_lessons'] = dbJsonDecode($row['completed_lessons_json'] ?? null, $data['completed_lessons'] ?? []);
    $data['passed_tests'] = dbJsonDecode($row['passed_tests_json'] ?? null, $data['passed_tests'] ?? []);
    $data['completed_courses'] = dbJsonDecode($row['completed_courses_json'] ?? null, $data['completed_courses'] ?? []);

    return normalizeUserRecord($data);
}

function getUser($uid): array
{
    $row = dbFetchOne('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => (string)$uid]);

    if (empty($row)) {
        return [];
    }

    return userRowToArray($row);
}

function saveUser($uid, $data): bool
{
    $uid = (string)$uid;
    $user = normalizeUserRecord(array_merge(is_array($data) ? $data : [], ['id' => $uid]));
    $payload = $user;
    unset(
        $payload['id'],
        $payload['name'],
        $payload['username'],
        $payload['lang'],
        $payload['role'],
        $payload['step'],
        $payload['last_lesson_id'],
        $payload['current_course_id'],
        $payload['blocked_until'],
        $payload['purchased_courses'],
        $payload['completed_lessons'],
        $payload['passed_tests'],
        $payload['completed_courses'],
        $payload['created_at'],
        $payload['updated_at']
    );

    return dbExecute(
        'INSERT INTO users (
            id, name, username, lang, role, step, last_lesson_id, current_course_id, blocked_until,
            purchased_courses_json, completed_lessons_json, passed_tests_json, completed_courses_json,
            data_json, created_at, updated_at
        ) VALUES (
            :id, :name, :username, :lang, :role, :step, :last_lesson_id, :current_course_id, :blocked_until,
            :purchased_courses_json, :completed_lessons_json, :passed_tests_json, :completed_courses_json,
            :data_json, :created_at, :updated_at
        ) ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            username = VALUES(username),
            lang = VALUES(lang),
            role = VALUES(role),
            step = VALUES(step),
            last_lesson_id = VALUES(last_lesson_id),
            current_course_id = VALUES(current_course_id),
            blocked_until = VALUES(blocked_until),
            purchased_courses_json = VALUES(purchased_courses_json),
            completed_lessons_json = VALUES(completed_lessons_json),
            passed_tests_json = VALUES(passed_tests_json),
            completed_courses_json = VALUES(completed_courses_json),
            data_json = VALUES(data_json),
            created_at = VALUES(created_at),
            updated_at = VALUES(updated_at)',
        [
            'id' => $uid,
            'name' => $user['name'],
            'username' => $user['username'],
            'lang' => $user['lang'],
            'role' => $user['role'],
            'step' => $user['step'],
            'last_lesson_id' => $user['last_lesson_id'],
            'current_course_id' => $user['current_course_id'],
            'blocked_until' => $user['blocked_until'],
            'purchased_courses_json' => dbJsonEncode($user['purchased_courses']),
            'completed_lessons_json' => dbJsonEncode($user['completed_lessons']),
            'passed_tests_json' => dbJsonEncode($user['passed_tests']),
            'completed_courses_json' => dbJsonEncode($user['completed_courses']),
            'data_json' => dbJsonEncode($payload),
            'created_at' => $user['created_at'],
            'updated_at' => $user['updated_at'],
        ]
    );
}

function ensureUserExists($uid, $extra = []): array
{
    $uid = (string)$uid;
    $user = getUser($uid);
    $isNew = empty($user);

    if ($isNew) {
        $user = DEFAULT_USER_DATA;
        $user['id'] = $uid;
        $user['created_at'] = date('Y-m-d H:i:s');
    }

    if (isset($extra['name'])) {
        $user['name'] = (string)$extra['name'];
    }

    if (isset($extra['username'])) {
        $user['username'] = (string)$extra['username'];
    }

    saveUser($uid, $user);

    $stats = getStats();
    $stats['users_count'] = getUsersCount();
    saveStats($stats);

    if ($isNew && function_exists('notifyAdminsEvent')) {
        $details = $user['name'] ?? '-';

        if (!empty($user['username'])) {
            $details .= ' @' . $user['username'];
        }

        notifyAdminsEvent(
            'new_user',
            'notification_new_user',
            'notification_action_new_user',
            $details,
            isset($user['name']) ? (string)$user['name'] : 'User',
            $uid
        );
    }

    return getUser($uid);
}

function setUserLang($uid, $lang): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $user['lang'] = $lang;
    saveUser($uid, $user);
}

function getUserLang($uid): string
{
    $user = getUser($uid);

    if (empty($user)) {
        return DEFAULT_LANG;
    }

    return !empty($user['lang']) ? (string)$user['lang'] : DEFAULT_LANG;
}

function setUserRole($uid, $role): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $user['role'] = (string)$role;
    saveUser($uid, $user);
}

function getUserRole($uid): string
{
    $user = getUser($uid);

    if (empty($user)) {
        return 'user';
    }

    return isset($user['role']) ? (string)$user['role'] : 'user';
}

function setCurrentCourse($uid, $course_id): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $user['current_course_id'] = $course_id !== null ? (string)$course_id : null;
    saveUser($uid, $user);
}

function getCurrentCourse($uid): ?string
{
    $user = getUser($uid);

    if (empty($user)) {
        return null;
    }

    return isset($user['current_course_id']) && $user['current_course_id'] !== '' ? (string)$user['current_course_id'] : null;
}

function addPurchasedCourse($uid, $course_id): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $courseId = (string)$course_id;

    if (!in_array($courseId, $user['purchased_courses'], true)) {
        $user['purchased_courses'][] = $courseId;
    }

    $user['current_course_id'] = $courseId;

    saveUser($uid, $user);
}

function hasPurchasedCourse($uid, $course_id): bool
{
    $user = getUser($uid);

    if (empty($user) || !isset($user['purchased_courses']) || !is_array($user['purchased_courses'])) {
        return false;
    }

    return in_array((string)$course_id, array_map('strval', $user['purchased_courses']), true);
}

function getCompletedLessons($uid): array
{
    $user = getUser($uid);

    if (empty($user) || !isset($user['completed_lessons']) || !is_array($user['completed_lessons'])) {
        return [];
    }

    return array_values($user['completed_lessons']);
}

function markLessonCompleted($uid, $lesson_id): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $lessonId = (string)$lesson_id;

    if (!in_array($lessonId, $user['completed_lessons'], true)) {
        $user['completed_lessons'][] = $lessonId;
    }

    saveUser($uid, $user);
}

function getPassedTests($uid): array
{
    $user = getUser($uid);

    if (empty($user) || !isset($user['passed_tests']) || !is_array($user['passed_tests'])) {
        return [];
    }

    return array_values($user['passed_tests']);
}

function hasPassedLessonTest($uid, $lesson_id): bool
{
    return in_array((string)$lesson_id, array_map('strval', getPassedTests($uid)), true);
}

function markLessonTestPassed($uid, $lesson_id): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $lessonId = (string)$lesson_id;

    if (!in_array($lessonId, $user['passed_tests'], true)) {
        $user['passed_tests'][] = $lessonId;
    }

    saveUser($uid, $user);
}

function getLastLessonId($uid): ?string
{
    $user = getUser($uid);

    if (empty($user)) {
        return null;
    }

    return !empty($user['last_lesson_id']) ? (string)$user['last_lesson_id'] : null;
}

function setLastLessonId($uid, $lesson_id): void
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $user['last_lesson_id'] = $lesson_id !== null ? (string)$lesson_id : null;
    saveUser($uid, $user);
}

function removeCourseFromAllUsers($course_id, $lesson_ids = []): bool
{
    $courseId = (string)$course_id;
    $lessonIds = array_map('strval', $lesson_ids);
    $users = getAllUsers();

    foreach ($users as $user) {
        $changed = false;

        if (($user['current_course_id'] ?? null) === $courseId) {
            $user['current_course_id'] = null;
            $changed = true;
        }

        $newPurchased = array_values(array_filter(
            array_map('strval', $user['purchased_courses'] ?? []),
            static fn(string $id): bool => $id !== $courseId
        ));

        if ($newPurchased !== ($user['purchased_courses'] ?? [])) {
            $user['purchased_courses'] = $newPurchased;
            $changed = true;
        }

        if (!empty($user['last_lesson_id']) && in_array((string)$user['last_lesson_id'], $lessonIds, true)) {
            $user['last_lesson_id'] = null;
            $changed = true;
        }

        foreach (['completed_lessons', 'passed_tests'] as $field) {
            $current = array_map('strval', $user[$field] ?? []);
            $filtered = array_values(array_filter(
                $current,
                static fn(string $id): bool => !in_array($id, $lessonIds, true)
            ));

            if ($filtered !== $current) {
                $user[$field] = $filtered;
                $changed = true;
            }
        }

        $completedCourses = array_map('strval', $user['completed_courses'] ?? []);
        $filteredCompletedCourses = array_values(array_filter(
            $completedCourses,
            static fn(string $id): bool => $id !== $courseId
        ));

        if ($filteredCompletedCourses !== $completedCourses) {
            $user['completed_courses'] = $filteredCompletedCourses;
            $changed = true;
        }

        if ($changed) {
            saveUser($user['id'], $user);
        }
    }

    return true;
}

function getAllUsers(): array
{
    $rows = dbFetchAllRows('SELECT * FROM users ORDER BY created_at DESC, id DESC');
    $items = [];

    foreach ($rows as $row) {
        $items[] = userRowToArray($row);
    }

    return $items;
}

function getUsersCount(): int
{
    return (int)dbScalar('SELECT COUNT(*) FROM users', [], 0);
}

function isUserBlocked($uid): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    return !empty($user['blocked_until']);
}

function blockUser($uid): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    $user['blocked_until'] = 'permanent';
    return saveUser($uid, $user);
}

function unblockUser($uid): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    $user['blocked_until'] = null;
    return saveUser($uid, $user);
}

function assignCourseToUser($uid, $course_id): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    $course = getCourse($course_id);

    if (empty($course)) {
        return false;
    }

    $courseId = (string)$course_id;

    if (!in_array($courseId, array_map('strval', $user['purchased_courses'] ?? []), true)) {
        $user['purchased_courses'][] = $courseId;
    }

    $user['current_course_id'] = $courseId;

    if (function_exists('getFirstLessonByCourse')) {
        $firstLesson = getFirstLessonByCourse($courseId);
        if (!empty($firstLesson['id'])) {
            $user['last_lesson_id'] = (string)$firstLesson['id'];
        }
    }

    return saveUser($uid, $user);
}

function removeCourseFromUser($uid, $course_id): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    $courseId = (string)$course_id;
    $lessonIds = [];

    if (function_exists('getLessonsByCourse')) {
        foreach (getLessonsByCourse($courseId) as $lesson) {
            if (!empty($lesson['id'])) {
                $lessonIds[] = (string)$lesson['id'];
            }
        }
    }

    $user['purchased_courses'] = array_values(array_filter(
        array_map('strval', $user['purchased_courses'] ?? []),
        static fn(string $id): bool => $id !== $courseId
    ));

    foreach (['completed_lessons', 'passed_tests'] as $field) {
        $user[$field] = array_values(array_filter(
            array_map('strval', $user[$field] ?? []),
            static fn(string $id): bool => !in_array($id, $lessonIds, true)
        ));
    }

    $user['completed_courses'] = array_values(array_filter(
        array_map('strval', $user['completed_courses'] ?? []),
        static fn(string $id): bool => $id !== $courseId
    ));

    if (($user['current_course_id'] ?? null) === $courseId) {
        $nextCourseId = $user['purchased_courses'][0] ?? null;
        $user['current_course_id'] = $nextCourseId;

        if ($nextCourseId !== null && function_exists('getFirstLessonByCourse')) {
            $firstLesson = getFirstLessonByCourse($nextCourseId);
            $user['last_lesson_id'] = !empty($firstLesson['id']) ? (string)$firstLesson['id'] : null;
        } else {
            $user['last_lesson_id'] = null;
        }
    } elseif (!empty($user['last_lesson_id']) && in_array((string)$user['last_lesson_id'], $lessonIds, true)) {
        $user['last_lesson_id'] = null;
    }

    return saveUser($uid, $user);
}

function getUsersWithCourses(): array
{
    return array_values(array_filter(
        getAllUsers(),
        static fn(array $user): bool => !empty($user['purchased_courses'])
    ));
}

function getUsersByCourse($course_id): array
{
    $courseId = (string)$course_id;

    return array_values(array_filter(
        getAllUsers(),
        static fn(array $user): bool => in_array($courseId, array_map('strval', $user['purchased_courses'] ?? []), true)
    ));
}

function getCompletedCourses($uid): array
{
    $user = getUser($uid);

    if (empty($user) || !isset($user['completed_courses']) || !is_array($user['completed_courses'])) {
        return [];
    }

    return array_values($user['completed_courses']);
}

function hasCompletedCourse($uid, $course_id): bool
{
    return in_array((string)$course_id, array_map('strval', getCompletedCourses($uid)), true);
}

function markCourseCompleted($uid, $course_id): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        return false;
    }

    $courseId = (string)$course_id;

    if (!in_array($courseId, $user['completed_courses'], true)) {
        $user['completed_courses'][] = $courseId;
        saveUser($uid, $user);
    } else {
        saveUser($uid, $user);
    }

    $stats = getStats();
    $stats['courses_completed'] = 0;

    foreach (getAllUsers() as $item) {
        $stats['courses_completed'] += count($item['completed_courses'] ?? []);
    }

    saveStats($stats);

    return true;
}

function getUsersWithoutCourses(): array
{
    return array_values(array_filter(
        getAllUsers(),
        static fn(array $user): bool => empty($user['purchased_courses'])
    ));
}
