<?php

declare(strict_types=1);

function getLessonFile($lesson_id): string
{
    return LESSONS_PATH . '/' . $lesson_id . '.json';
}

function createLessonId(): string
{
    return (string)(time() . random_int(1000, 9999));
}

function normalizeLessonRecord(array $lesson): array
{
    $defaults = [
        'id' => null,
        'course_id' => null,
        'title_uz' => '',
        'title_uz_cyrl' => '',
        'content_uz' => '',
        'content_uz_cyrl' => '',
        'video_file_id' => null,
        'video_file_unique_id' => null,
        'order' => 0,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => null,
    ];

    $data = array_merge($defaults, $lesson);
    $data['id'] = $data['id'] !== null ? (string)$data['id'] : null;
    $data['course_id'] = $data['course_id'] !== null ? (string)$data['course_id'] : null;
    $data['title_uz'] = (string)$data['title_uz'];
    $data['title_uz_cyrl'] = $data['title_uz_cyrl'] !== '' ? (string)$data['title_uz_cyrl'] : latinToCyrillic((string)$data['title_uz']);
    $data['content_uz'] = (string)$data['content_uz'];
    $data['content_uz_cyrl'] = $data['content_uz_cyrl'] !== '' ? (string)$data['content_uz_cyrl'] : latinToCyrillic((string)$data['content_uz']);
    $data['video_file_id'] = $data['video_file_id'] !== null && $data['video_file_id'] !== '' ? (string)$data['video_file_id'] : null;
    $data['video_file_unique_id'] = $data['video_file_unique_id'] !== null && $data['video_file_unique_id'] !== '' ? (string)$data['video_file_unique_id'] : null;
    $data['order'] = max(0, (int)$data['order']);
    $data['created_at'] = $data['created_at'] ?: date('Y-m-d H:i:s');

    return $data;
}

function lessonRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);

    if (!is_array($data)) {
        $data = [];
    }

    $data['id'] = (string)($row['id'] ?? ($data['id'] ?? ''));
    $data['course_id'] = (string)($row['course_id'] ?? ($data['course_id'] ?? ''));
    $data['title_uz'] = (string)($row['title_uz'] ?? ($data['title_uz'] ?? ''));
    $data['title_uz_cyrl'] = (string)($row['title_uz_cyrl'] ?? ($data['title_uz_cyrl'] ?? ''));
    $data['content_uz'] = (string)($row['content_uz'] ?? ($data['content_uz'] ?? ''));
    $data['content_uz_cyrl'] = (string)($row['content_uz_cyrl'] ?? ($data['content_uz_cyrl'] ?? ''));
    $data['video_file_id'] = $row['video_file_id'] ?? ($data['video_file_id'] ?? null);
    $data['video_file_unique_id'] = $row['video_file_unique_id'] ?? ($data['video_file_unique_id'] ?? null);
    $data['order'] = (int)($row['lesson_order'] ?? ($data['order'] ?? 0));
    $data['created_at'] = $row['created_at'] ?? ($data['created_at'] ?? null);
    $data['updated_at'] = $row['updated_at'] ?? ($data['updated_at'] ?? null);

    return normalizeLessonRecord($data);
}

function saveLesson($lesson_id, $data): bool
{
    $lessonId = (string)$lesson_id;
    $lesson = normalizeLessonRecord(array_merge(is_array($data) ? $data : [], ['id' => $lessonId]));
    $payload = $lesson;
    unset(
        $payload['id'],
        $payload['course_id'],
        $payload['title_uz'],
        $payload['title_uz_cyrl'],
        $payload['content_uz'],
        $payload['content_uz_cyrl'],
        $payload['video_file_id'],
        $payload['video_file_unique_id'],
        $payload['order'],
        $payload['created_at'],
        $payload['updated_at']
    );

    return dbExecute(
        'INSERT INTO lessons (
            id, course_id, title_uz, title_uz_cyrl, content_uz, content_uz_cyrl,
            video_file_id, video_file_unique_id, lesson_order, data_json, created_at, updated_at
        ) VALUES (
            :id, :course_id, :title_uz, :title_uz_cyrl, :content_uz, :content_uz_cyrl,
            :video_file_id, :video_file_unique_id, :lesson_order, :data_json, :created_at, :updated_at
        ) ON DUPLICATE KEY UPDATE
            course_id = VALUES(course_id),
            title_uz = VALUES(title_uz),
            title_uz_cyrl = VALUES(title_uz_cyrl),
            content_uz = VALUES(content_uz),
            content_uz_cyrl = VALUES(content_uz_cyrl),
            video_file_id = VALUES(video_file_id),
            video_file_unique_id = VALUES(video_file_unique_id),
            lesson_order = VALUES(lesson_order),
            data_json = VALUES(data_json),
            created_at = VALUES(created_at),
            updated_at = VALUES(updated_at)',
        [
            'id' => $lessonId,
            'course_id' => $lesson['course_id'],
            'title_uz' => $lesson['title_uz'],
            'title_uz_cyrl' => $lesson['title_uz_cyrl'],
            'content_uz' => $lesson['content_uz'],
            'content_uz_cyrl' => $lesson['content_uz_cyrl'],
            'video_file_id' => $lesson['video_file_id'],
            'video_file_unique_id' => $lesson['video_file_unique_id'],
            'lesson_order' => $lesson['order'],
            'data_json' => dbJsonEncode($payload),
            'created_at' => $lesson['created_at'],
            'updated_at' => $lesson['updated_at'],
        ]
    );
}

function getLesson($lesson_id): array
{
    $row = dbFetchOne('SELECT * FROM lessons WHERE id = :id LIMIT 1', ['id' => (string)$lesson_id]);

    if (empty($row)) {
        return [];
    }

    return lessonRowToArray($row);
}

function getAllLessons(): array
{
    $rows = dbFetchAllRows('SELECT * FROM lessons ORDER BY course_id ASC, lesson_order ASC, id ASC');
    $items = [];

    foreach ($rows as $row) {
        $items[] = lessonRowToArray($row);
    }

    return $items;
}

function getLessonsCount(): int
{
    return (int)dbScalar('SELECT COUNT(*) FROM lessons', [], 0);
}

function getLessonsByCourse($course_id): array
{
    $rows = dbFetchAllRows(
        'SELECT * FROM lessons WHERE course_id = :course_id ORDER BY lesson_order ASC, id ASC',
        ['course_id' => (string)$course_id]
    );

    $items = [];
    foreach ($rows as $row) {
        $items[] = lessonRowToArray($row);
    }

    return $items;
}

function getLessonsCountByCourse($course_id): int
{
    return (int)dbScalar(
        'SELECT COUNT(*) FROM lessons WHERE course_id = :course_id',
        ['course_id' => (string)$course_id],
        0
    );
}

function getFirstLessonByCourse($course_id): array
{
    $lessons = getLessonsByCourse($course_id);

    return $lessons[0] ?? [];
}

function getNextLessonByCurrent($course_id, $current_order): array
{
    $row = dbFetchOne(
        'SELECT * FROM lessons WHERE course_id = :course_id AND lesson_order = :lesson_order LIMIT 1',
        [
            'course_id' => (string)$course_id,
            'lesson_order' => ((int)$current_order) + 1,
        ]
    );

    if (empty($row)) {
        return [];
    }

    return lessonRowToArray($row);
}

function createLesson($course_id, $title_uz, $content_uz, $video_file_id = null, $video_file_unique_id = null): array
{
    $lesson_id = createLessonId();
    $order = getLessonsCountByCourse($course_id) + 1;

    $lesson = [
        'id' => $lesson_id,
        'course_id' => (string)$course_id,
        'title_uz' => (string)$title_uz,
        'title_uz_cyrl' => latinToCyrillic((string)$title_uz),
        'content_uz' => (string)$content_uz,
        'content_uz_cyrl' => latinToCyrillic((string)$content_uz),
        'video_file_id' => $video_file_id,
        'video_file_unique_id' => $video_file_unique_id,
        'order' => $order,
        'created_at' => date('Y-m-d H:i:s'),
    ];

    saveLesson($lesson_id, $lesson);

    return getLesson($lesson_id);
}

function updateLesson($lesson_id, $title_uz, $content_uz, $video_file_id = null, $video_file_unique_id = null): bool
{
    $lesson = getLesson($lesson_id);

    if (empty($lesson)) {
        return false;
    }

    $lesson['title_uz'] = (string)$title_uz;
    $lesson['title_uz_cyrl'] = latinToCyrillic((string)$title_uz);
    $lesson['content_uz'] = (string)$content_uz;
    $lesson['content_uz_cyrl'] = latinToCyrillic((string)$content_uz);
    $lesson['video_file_id'] = $video_file_id;
    $lesson['video_file_unique_id'] = $video_file_unique_id;
    $lesson['updated_at'] = date('Y-m-d H:i:s');

    return saveLesson($lesson_id, $lesson);
}

function getLessonTitleByLang($lesson, $lang): string
{
    if ($lang === 'uz_cyrl') {
        return isset($lesson['title_uz_cyrl']) && $lesson['title_uz_cyrl'] !== ''
            ? (string)$lesson['title_uz_cyrl']
            : (string)($lesson['title_uz'] ?? '');
    }

    return (string)($lesson['title_uz'] ?? '');
}

function getLessonContentByLang($lesson, $lang): string
{
    if ($lang === 'uz_cyrl') {
        return isset($lesson['content_uz_cyrl']) && $lesson['content_uz_cyrl'] !== ''
            ? (string)$lesson['content_uz_cyrl']
            : (string)($lesson['content_uz'] ?? '');
    }

    return (string)($lesson['content_uz'] ?? '');
}

function reorderLessonsInCourse($course_id): bool
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        return true;
    }

    $order = 1;

    foreach ($lessons as $lesson) {
        if (empty($lesson['id'])) {
            continue;
        }

        $lesson['order'] = $order;
        saveLesson($lesson['id'], $lesson);
        $order++;
    }

    return true;
}

function deleteLesson($lesson_id): bool
{
    $lesson = getLesson($lesson_id);

    if (empty($lesson)) {
        return false;
    }

    $course_id = $lesson['course_id'] ?? null;

    if (function_exists('deleteTestsByLesson')) {
        deleteTestsByLesson($lesson_id);
    }

    dbExecute('DELETE FROM lessons WHERE id = :id', ['id' => (string)$lesson_id]);

    if ($course_id) {
        reorderLessonsInCourse($course_id);
    }

    return true;
}
