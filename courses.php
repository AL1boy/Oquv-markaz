<?php

declare(strict_types=1);

function getCourseFile($course_id): string
{
    return COURSES_PATH . '/' . $course_id . '.json';
}

function createCourseId(): string
{
    return (string)(time() . random_int(1000, 9999));
}

function normalizeCourseRecord(array $course): array
{
    $defaults = [
        'id' => null,
        'name_uz' => '',
        'name_uz_cyrl' => '',
        'description_uz' => '',
        'description_uz_cyrl' => '',
        'price' => '',
        'channel_id' => null,
        'channel_title' => '',
        'channel_username' => null,
        'invite_link' => '',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => null,
    ];

    $data = array_merge($defaults, $course);
    $data['id'] = $data['id'] !== null ? (string)$data['id'] : null;
    $data['name_uz'] = (string)$data['name_uz'];
    $data['name_uz_cyrl'] = $data['name_uz_cyrl'] !== '' ? (string)$data['name_uz_cyrl'] : latinToCyrillic((string)$data['name_uz']);
    $data['description_uz'] = (string)$data['description_uz'];
    $data['description_uz_cyrl'] = $data['description_uz_cyrl'] !== '' ? (string)$data['description_uz_cyrl'] : latinToCyrillic((string)$data['description_uz']);
    $data['price'] = (string)$data['price'];
    $data['channel_id'] = $data['channel_id'] !== null && $data['channel_id'] !== '' ? (string)$data['channel_id'] : null;
    $data['channel_title'] = (string)($data['channel_title'] ?? '');
    $data['channel_username'] = $data['channel_username'] !== null && $data['channel_username'] !== '' ? (string)$data['channel_username'] : null;
    $data['invite_link'] = (string)($data['invite_link'] ?? '');
    $data['status'] = (string)($data['status'] ?? 'active');
    $data['created_at'] = $data['created_at'] ?: date('Y-m-d H:i:s');
    $data['updated_at'] = $data['updated_at'] ?: null;

    return $data;
}

function courseRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);
    if (!is_array($data)) {
        $data = [];
    }

    $data['id'] = (string)($row['id'] ?? ($data['id'] ?? ''));
    $data['name_uz'] = (string)($row['name_uz'] ?? ($data['name_uz'] ?? ''));
    $data['name_uz_cyrl'] = (string)($row['name_uz_cyrl'] ?? ($data['name_uz_cyrl'] ?? ''));
    $data['description_uz'] = (string)($row['description_uz'] ?? ($data['description_uz'] ?? ''));
    $data['description_uz_cyrl'] = (string)($row['description_uz_cyrl'] ?? ($data['description_uz_cyrl'] ?? ''));
    $data['price'] = (string)($row['price'] ?? ($data['price'] ?? ''));
    $data['channel_id'] = $row['channel_id'] ?? ($data['channel_id'] ?? null);
    $data['channel_title'] = (string)($row['channel_title'] ?? ($data['channel_title'] ?? ''));
    $data['channel_username'] = $row['channel_username'] ?? ($data['channel_username'] ?? null);
    $data['invite_link'] = (string)($row['invite_link'] ?? ($data['invite_link'] ?? ''));
    $data['status'] = (string)($row['status'] ?? ($data['status'] ?? 'active'));
    $data['created_at'] = $row['created_at'] ?? ($data['created_at'] ?? null);
    $data['updated_at'] = $row['updated_at'] ?? ($data['updated_at'] ?? null);

    return normalizeCourseRecord($data);
}

function saveCourse($course_id, $data): bool
{
    $courseId = (string)$course_id;
    $course = normalizeCourseRecord(array_merge(is_array($data) ? $data : [], ['id' => $courseId]));
    $payload = $course;
    unset(
        $payload['id'],
        $payload['name_uz'],
        $payload['name_uz_cyrl'],
        $payload['description_uz'],
        $payload['description_uz_cyrl'],
        $payload['price'],
        $payload['channel_id'],
        $payload['channel_title'],
        $payload['channel_username'],
        $payload['invite_link'],
        $payload['status'],
        $payload['created_at'],
        $payload['updated_at']
    );

    return dbExecute(
        'INSERT INTO courses (
            id, name_uz, name_uz_cyrl, description_uz, description_uz_cyrl,
            price, channel_id, channel_title, channel_username, invite_link,
            status, data_json, created_at, updated_at
        ) VALUES (
            :id, :name_uz, :name_uz_cyrl, :description_uz, :description_uz_cyrl,
            :price, :channel_id, :channel_title, :channel_username, :invite_link,
            :status, :data_json, :created_at, :updated_at
        ) ON DUPLICATE KEY UPDATE
            name_uz = VALUES(name_uz),
            name_uz_cyrl = VALUES(name_uz_cyrl),
            description_uz = VALUES(description_uz),
            description_uz_cyrl = VALUES(description_uz_cyrl),
            price = VALUES(price),
            channel_id = VALUES(channel_id),
            channel_title = VALUES(channel_title),
            channel_username = VALUES(channel_username),
            invite_link = VALUES(invite_link),
            status = VALUES(status),
            data_json = VALUES(data_json),
            created_at = VALUES(created_at),
            updated_at = VALUES(updated_at)',
        [
            'id' => $courseId,
            'name_uz' => $course['name_uz'],
            'name_uz_cyrl' => $course['name_uz_cyrl'],
            'description_uz' => $course['description_uz'],
            'description_uz_cyrl' => $course['description_uz_cyrl'],
            'price' => $course['price'],
            'channel_id' => $course['channel_id'],
            'channel_title' => $course['channel_title'],
            'channel_username' => $course['channel_username'],
            'invite_link' => $course['invite_link'],
            'status' => $course['status'],
            'data_json' => dbJsonEncode($payload),
            'created_at' => $course['created_at'],
            'updated_at' => $course['updated_at'],
        ]
    );
}

function getCourse($course_id): array
{
    $row = dbFetchOne('SELECT * FROM courses WHERE id = :id LIMIT 1', ['id' => (string)$course_id]);

    if (empty($row)) {
        return [];
    }

    return courseRowToArray($row);
}

function getAllCourses(): array
{
    $rows = dbFetchAllRows('SELECT * FROM courses ORDER BY created_at DESC, id DESC');
    $items = [];

    foreach ($rows as $row) {
        $items[] = courseRowToArray($row);
    }

    return $items;
}

function getCoursesCount(): int
{
    return (int)dbScalar('SELECT COUNT(*) FROM courses', [], 0);
}

function createCourse($name_uz, $description_uz, $price, $extra = []): array
{
    $course_id = createCourseId();

    $course = [
        'id' => $course_id,
        'name_uz' => $name_uz,
        'name_uz_cyrl' => latinToCyrillic((string)$name_uz),
        'description_uz' => $description_uz,
        'description_uz_cyrl' => latinToCyrillic((string)$description_uz),
        'price' => $price,
        'channel_id' => $extra['channel_id'] ?? null,
        'channel_title' => $extra['channel_title'] ?? '',
        'channel_username' => $extra['channel_username'] ?? null,
        'invite_link' => $extra['invite_link'] ?? '',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
    ];

    saveCourse($course_id, $course);

    return getCourse($course_id);
}

function getCourseNameByLang($course, $lang): string
{
    if ($lang === 'uz_cyrl') {
        return isset($course['name_uz_cyrl']) && $course['name_uz_cyrl'] !== ''
            ? (string)$course['name_uz_cyrl']
            : (string)($course['name_uz'] ?? '');
    }

    return (string)($course['name_uz'] ?? '');
}

function getCourseDescriptionByLang($course, $lang): string
{
    if ($lang === 'uz_cyrl') {
        return isset($course['description_uz_cyrl']) && $course['description_uz_cyrl'] !== ''
            ? (string)$course['description_uz_cyrl']
            : (string)($course['description_uz'] ?? '');
    }

    return (string)($course['description_uz'] ?? '');
}

function deleteCourse($course_id): bool
{
    $course = getCourse($course_id);

    if (empty($course)) {
        return false;
    }

    $lessons = function_exists('getLessonsByCourse') ? getLessonsByCourse($course_id) : [];
    $lesson_ids = [];

    foreach ($lessons as $lesson) {
        if (!empty($lesson['id'])) {
            $lesson_ids[] = (string)$lesson['id'];

            if (function_exists('deleteTestsByLesson')) {
                deleteTestsByLesson($lesson['id']);
            }
        }
    }

    dbExecute('DELETE FROM lessons WHERE course_id = :course_id', ['course_id' => (string)$course_id]);
    dbExecute('DELETE FROM courses WHERE id = :id', ['id' => (string)$course_id]);

    if (function_exists('removeCourseFromAllUsers')) {
        removeCourseFromAllUsers($course_id, $lesson_ids);
    }

    return true;
}

function updateCourse($course_id, $name_uz, $description_uz, $price, $extra = []): bool
{
    $course = getCourse($course_id);

    if (empty($course)) {
        return false;
    }

    $course['name_uz'] = (string)$name_uz;
    $course['name_uz_cyrl'] = latinToCyrillic((string)$name_uz);
    $course['description_uz'] = (string)$description_uz;
    $course['description_uz_cyrl'] = latinToCyrillic((string)$description_uz);
    $course['price'] = (string)$price;

    if (array_key_exists('channel_id', $extra)) {
        $course['channel_id'] = $extra['channel_id'];
    }

    if (array_key_exists('channel_title', $extra)) {
        $course['channel_title'] = $extra['channel_title'];
    }

    if (array_key_exists('channel_username', $extra)) {
        $course['channel_username'] = $extra['channel_username'];
    }

    if (array_key_exists('invite_link', $extra)) {
        $course['invite_link'] = $extra['invite_link'];
    }

    $course['updated_at'] = date('Y-m-d H:i:s');

    return saveCourse($course_id, $course);
}
