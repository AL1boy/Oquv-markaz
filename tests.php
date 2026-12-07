<?php

declare(strict_types=1);

function tests_t($uid, $key): string
{
    $lang = function_exists('getUserLang') ? getUserLang($uid) : 'uz';

    $local = [
        'uz' => [
            'test_not_found' => "❌ Testda savollar topilmadi.",
            'test_result' => "📊 Test natijasi",
            'correct_answers' => "To'g'ri javoblar",
            'percent' => "Foiz",
            'time_spent' => "Vaqt",
            'test_timeout' => "⌛ Test vaqti tugadi",
            'test_passed' => "🎉 Testdan o'tdingiz",
            'test_failed' => "❌ Testdan o'tolmadingiz",
            'next_lesson_opened' => "Keyingi dars ochildi",
            'all_course_tests_passed' => "🏁 Siz kursdagi barcha testlardan o'tdingiz",
            'your_answer' => "Sizning javob",
            'correct_answer' => "To'g'ri javob",
            'remaining_time' => "Qolgan vaqt",
            'test_answer_process_error' => "❌ Test javobini qayta ishlashda xatolik.",
        ],
        'uz_cyrl' => [
            'test_not_found' => "❌ Тестда саволлар топилмади.",
            'test_result' => "📊 Тест натижаси",
            'correct_answers' => "Тўғри жавоблар",
            'percent' => "Фоиз",
            'time_spent' => "Вақт",
            'test_timeout' => "⌛ Тест вақти тугади",
            'test_passed' => "🎉 Тестдан ўтдингиз",
            'test_failed' => "❌ Тестдан ўтолмадингиз",
            'next_lesson_opened' => "Кейинги дарс очилди",
            'all_course_tests_passed' => "🏁 Сиз курсдаги барча тестлардан ўтдингиз",
            'your_answer' => "Сизнинг жавоб",
            'correct_answer' => "Тўғри жавоб",
            'remaining_time' => "Қолган вақт",
            'test_answer_process_error' => "❌ Тест жавобини қайта ишлашда хатолик.",
        ],
    ];

    if (function_exists('t')) {
        $translated = t($uid, $key);
        if ($translated !== $key) {
            return $translated;
        }
    }

    return $local[$lang][$key] ?? $local['uz'][$key] ?? $key;
}

function getTestFile($id): string
{
    return TESTS_PATH . '/' . $id . '.json';
}

function createTestId(): string
{
    return (string)(time() . random_int(1000, 9999));
}

function normalizeTestRecord(array $test): array
{
    $defaults = [
        'id' => null,
        'course_id' => null,
        'lesson_id' => null,
        'question_uz' => '',
        'question_uz_cyrl' => '',
        'options_uz' => [],
        'options_uz_cyrl' => [],
        'correct_index' => 0,
        'image_file_id' => null,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => null,
    ];

    $data = array_merge($defaults, $test);
    $data['id'] = $data['id'] !== null ? (string)$data['id'] : null;
    $data['course_id'] = $data['course_id'] !== null ? (string)$data['course_id'] : null;
    $data['lesson_id'] = $data['lesson_id'] !== null ? (string)$data['lesson_id'] : null;
    $data['question_uz'] = (string)$data['question_uz'];
    $data['question_uz_cyrl'] = $data['question_uz_cyrl'] !== '' ? (string)$data['question_uz_cyrl'] : latinToCyrillic((string)$data['question_uz']);
    $data['options_uz'] = is_array($data['options_uz']) ? array_values($data['options_uz']) : [];
    $data['options_uz_cyrl'] = is_array($data['options_uz_cyrl']) ? array_values($data['options_uz_cyrl']) : [];
    $data['correct_index'] = (int)$data['correct_index'];
    $data['image_file_id'] = $data['image_file_id'] !== null && $data['image_file_id'] !== '' ? (string)$data['image_file_id'] : null;
    $data['created_at'] = $data['created_at'] ?: date('Y-m-d H:i:s');

    return $data;
}

function testRowToArray(array $row): array
{
    $data = dbJsonDecode($row['data_json'] ?? null, []);

    if (!is_array($data)) {
        $data = [];
    }

    $data['id'] = (string)($row['id'] ?? ($data['id'] ?? ''));
    $data['course_id'] = (string)($row['course_id'] ?? ($data['course_id'] ?? ''));
    $data['lesson_id'] = (string)($row['lesson_id'] ?? ($data['lesson_id'] ?? ''));
    $data['question_uz'] = (string)($row['question_uz'] ?? ($data['question_uz'] ?? ''));
    $data['question_uz_cyrl'] = (string)($row['question_uz_cyrl'] ?? ($data['question_uz_cyrl'] ?? ''));
    $data['options_uz'] = dbJsonDecode($row['options_uz_json'] ?? null, $data['options_uz'] ?? []);
    $data['options_uz_cyrl'] = dbJsonDecode($row['options_uz_cyrl_json'] ?? null, $data['options_uz_cyrl'] ?? []);
    $data['correct_index'] = (int)($row['correct_index'] ?? ($data['correct_index'] ?? 0));
    $data['image_file_id'] = $row['image_file_id'] ?? ($data['image_file_id'] ?? null);
    $data['created_at'] = $row['created_at'] ?? ($data['created_at'] ?? null);
    $data['updated_at'] = $row['updated_at'] ?? ($data['updated_at'] ?? null);

    return normalizeTestRecord($data);
}

function saveTest($id, $data): bool
{
    $testId = (string)$id;
    $test = normalizeTestRecord(array_merge(is_array($data) ? $data : [], ['id' => $testId]));
    $payload = $test;
    unset(
        $payload['id'],
        $payload['course_id'],
        $payload['lesson_id'],
        $payload['question_uz'],
        $payload['question_uz_cyrl'],
        $payload['options_uz'],
        $payload['options_uz_cyrl'],
        $payload['correct_index'],
        $payload['image_file_id'],
        $payload['created_at'],
        $payload['updated_at']
    );

    return dbExecute(
        'INSERT INTO tests (
            id, course_id, lesson_id, question_uz, question_uz_cyrl,
            options_uz_json, options_uz_cyrl_json, correct_index, image_file_id,
            data_json, created_at, updated_at
        ) VALUES (
            :id, :course_id, :lesson_id, :question_uz, :question_uz_cyrl,
            :options_uz_json, :options_uz_cyrl_json, :correct_index, :image_file_id,
            :data_json, :created_at, :updated_at
        ) ON DUPLICATE KEY UPDATE
            course_id = VALUES(course_id),
            lesson_id = VALUES(lesson_id),
            question_uz = VALUES(question_uz),
            question_uz_cyrl = VALUES(question_uz_cyrl),
            options_uz_json = VALUES(options_uz_json),
            options_uz_cyrl_json = VALUES(options_uz_cyrl_json),
            correct_index = VALUES(correct_index),
            image_file_id = VALUES(image_file_id),
            data_json = VALUES(data_json),
            created_at = VALUES(created_at),
            updated_at = VALUES(updated_at)',
        [
            'id' => $testId,
            'course_id' => $test['course_id'],
            'lesson_id' => $test['lesson_id'],
            'question_uz' => $test['question_uz'],
            'question_uz_cyrl' => $test['question_uz_cyrl'],
            'options_uz_json' => dbJsonEncode($test['options_uz']),
            'options_uz_cyrl_json' => dbJsonEncode($test['options_uz_cyrl']),
            'correct_index' => $test['correct_index'],
            'image_file_id' => $test['image_file_id'],
            'data_json' => dbJsonEncode($payload),
            'created_at' => $test['created_at'],
            'updated_at' => $test['updated_at'],
        ]
    );
}

function getTest($id): array
{
    $row = dbFetchOne('SELECT * FROM tests WHERE id = :id LIMIT 1', ['id' => (string)$id]);

    if (empty($row)) {
        return [];
    }

    return testRowToArray($row);
}

function getAllTests(): array
{
    $rows = dbFetchAllRows('SELECT * FROM tests ORDER BY lesson_id ASC, id ASC');
    $items = [];

    foreach ($rows as $row) {
        $items[] = testRowToArray($row);
    }

    return $items;
}

function getTestsByLesson($lesson_id): array
{
    $rows = dbFetchAllRows(
        'SELECT * FROM tests WHERE lesson_id = :lesson_id ORDER BY id ASC',
        ['lesson_id' => (string)$lesson_id]
    );

    $items = [];
    foreach ($rows as $row) {
        $items[] = testRowToArray($row);
    }

    return $items;
}

function getTestsCountByLesson($lesson_id): int
{
    return (int)dbScalar(
        'SELECT COUNT(*) FROM tests WHERE lesson_id = :lesson_id',
        ['lesson_id' => (string)$lesson_id],
        0
    );
}

function createTestQuestion($course_id, $lesson_id, $question, $options, $correct_index, $image = null): array
{
    $id = createTestId();

    $options_uz = array_values(is_array($options) ? $options : []);
    $options_uz_cyrl = [];

    foreach ($options_uz as $opt) {
        $options_uz_cyrl[] = latinToCyrillic((string)$opt);
    }

    $data = [
        'id' => $id,
        'course_id' => (string)$course_id,
        'lesson_id' => (string)$lesson_id,
        'question_uz' => (string)$question,
        'question_uz_cyrl' => latinToCyrillic((string)$question),
        'options_uz' => $options_uz,
        'options_uz_cyrl' => $options_uz_cyrl,
        'correct_index' => (int)$correct_index,
        'image_file_id' => $image,
        'created_at' => date('Y-m-d H:i:s'),
    ];

    saveTest($id, $data);

    return getTest($id);
}

function getTestSettings(): array
{
    $settings = getSettings();

    return [
        'test_enabled' => isset($settings['test_enabled']) ? (bool)$settings['test_enabled'] : true,
        'questions_per_test' => isset($settings['questions_per_test']) ? max(1, (int)$settings['questions_per_test']) : 10,
        'passing_percent' => isset($settings['passing_percent']) ? (int)$settings['passing_percent'] : 70,
        'time_limit_minutes' => isset($settings['time_limit_minutes']) ? max(1, (int)$settings['time_limit_minutes']) : 15,
        'attempt_limit' => isset($settings['attempt_limit']) ? max(1, (int)$settings['attempt_limit']) : 3,
        'shuffle_questions' => isset($settings['shuffle_questions']) ? (bool)$settings['shuffle_questions'] : true,
        'shuffle_options' => isset($settings['shuffle_options']) ? (bool)$settings['shuffle_options'] : true,
        'show_detailed_results' => isset($settings['show_detailed_results']) ? (bool)$settings['show_detailed_results'] : true,
    ];
}

function startTestSession($uid, $course_id, $lesson_id, $tests): void
{
    $settings = getTestSettings();

    $ids = [];
    foreach ($tests as $t) {
        if (isset($t['id'])) {
            $ids[] = (string)$t['id'];
        }
    }

    if ($settings['shuffle_questions']) {
        shuffle($ids);
    }

    $ids = array_slice($ids, 0, $settings['questions_per_test']);

    $temp = getTemp($uid);
    $temp['test_session'] = [
        'course_id' => (string)$course_id,
        'lesson_id' => (string)$lesson_id,
        'questions' => array_values($ids),
        'current' => 0,
        'correct' => 0,
        'started_at' => time(),
        'time_limit_minutes' => $settings['time_limit_minutes'],
        'answers' => [],
    ];

    saveTemp($uid, $temp);
}

function getCurrentTestSession($uid): array
{
    $temp = getTemp($uid);

    if (!isset($temp['test_session']) || !is_array($temp['test_session'])) {
        return [];
    }

    return $temp['test_session'];
}

function saveCurrentTestSession($uid, $session): bool
{
    $temp = getTemp($uid);
    $temp['test_session'] = is_array($session) ? $session : [];

    return saveTemp($uid, $temp);
}

function clearCurrentTestSession($uid): bool
{
    $temp = getTemp($uid);

    if (isset($temp['test_session'])) {
        unset($temp['test_session']);
    }

    return saveTemp($uid, $temp);
}

function getTestQuestionByLang($test, $lang): string
{
    if ($lang === 'uz_cyrl') {
        return isset($test['question_uz_cyrl']) ? (string)$test['question_uz_cyrl'] : (string)($test['question_uz'] ?? '');
    }

    return isset($test['question_uz']) ? (string)$test['question_uz'] : '';
}

function getTestOptionsByLang($test, $lang): array
{
    if ($lang === 'uz_cyrl') {
        return isset($test['options_uz_cyrl']) && is_array($test['options_uz_cyrl']) ? array_values($test['options_uz_cyrl']) : [];
    }

    return isset($test['options_uz']) && is_array($test['options_uz']) ? array_values($test['options_uz']) : [];
}

function buildShuffledOptions($test, $lang): array
{
    $settings = getTestSettings();
    $original = getTestOptionsByLang($test, $lang);
    $correctIndex = isset($test['correct_index']) ? (int)$test['correct_index'] : -1;

    $items = [];

    foreach ($original as $i => $optionText) {
        $items[] = [
            'text' => (string)$optionText,
            'original_index' => (int)$i,
        ];
    }

    if ($settings['shuffle_options']) {
        shuffle($items);
    }

    $newCorrectIndex = -1;
    $newOptions = [];

    foreach ($items as $newIndex => $item) {
        $newOptions[] = $item['text'];

        if ((int)$item['original_index'] === $correctIndex) {
            $newCorrectIndex = (int)$newIndex;
        }
    }

    return [
        'options' => $newOptions,
        'correct_index' => $newCorrectIndex,
    ];
}

function isTestSessionExpired($uid): bool
{
    $session = getCurrentTestSession($uid);

    if (empty($session)) {
        return false;
    }

    $startedAt = isset($session['started_at']) ? (int)$session['started_at'] : 0;
    $limit = isset($session['time_limit_minutes']) ? (int)$session['time_limit_minutes'] : 0;

    if ($startedAt <= 0 || $limit <= 0) {
        return false;
    }

    return time() >= ($startedAt + ($limit * 60));
}

function deleteTest($test_id): bool
{
    return dbExecute('DELETE FROM tests WHERE id = :id', ['id' => (string)$test_id]);
}

function getRemainingTestSeconds($uid): int
{
    $session = getCurrentTestSession($uid);

    if (empty($session)) {
        return 0;
    }

    $startedAt = isset($session['started_at']) ? (int)$session['started_at'] : 0;
    $limit = isset($session['time_limit_minutes']) ? (int)$session['time_limit_minutes'] : 0;

    if ($startedAt <= 0 || $limit <= 0) {
        return 0;
    }

    $remain = ($startedAt + ($limit * 60)) - time();

    return $remain > 0 ? $remain : 0;
}



function sendNextQuestion($chat_id, $uid): bool
{
    $session = getCurrentTestSession($uid);

    if (empty($session)) {
        return false;
    }

    if (isTestSessionExpired($uid)) {
        finishTest($chat_id, $uid, true);
        return true;
    }

    $questions = isset($session['questions']) && is_array($session['questions']) ? $session['questions'] : [];
    $current = isset($session['current']) ? (int)$session['current'] : 0;

    if ($current >= count($questions)) {
        finishTest($chat_id, $uid, false);
        return true;
    }

    $testId = $questions[$current];
    $test = getTest($testId);

    if (empty($test)) {
        $session['current'] = $current + 1;
        saveCurrentTestSession($uid, $session);

        return sendNextQuestion($chat_id, $uid);
    }

    $lang = getUserLang($uid);
    $question = getTestQuestionByLang($test, $lang);
    $shuffle = buildShuffledOptions($test, $lang);
    $options = $shuffle['options'];
    $correctIndex = $shuffle['correct_index'];

    if (!isset($session['answers']) || !is_array($session['answers'])) {
        $session['answers'] = [];
    }

    $session['answers'][$current] = [
        'test_id' => $testId,
        'shown_options' => $options,
        'correct_index' => $correctIndex,
        'user_answer_index' => null,
    ];

    saveCurrentTestSession($uid, $session);

    $remaining = getRemainingTestSeconds($uid);
    $minutes = floor($remaining / 60);
    $seconds = $remaining % 60;
    $timeText = sprintf('%02d:%02d', $minutes, $seconds);

    $text = ($current + 1) . "-savol / " . count($questions) . "\n";
    $text .= '⏱ ' . tests_t($uid, 'remaining_time') . ": {$timeText}\n\n";
    $text .= escapeHtml($question) . "\n\n";

    $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
    $flatButtons = [];

    foreach ($options as $i => $opt) {
        $label = $labels[$i] ?? (string)($i + 1);

        $text .= '<b>' . $label . ')</b> ' . escapeHtml((string)$opt) . "\n\n";

        $flatButtons[] = [
            'text' => $label,
            'callback_data' => 'test_answer_' . $current . '_' . $i,
        ];
    }

    $keyboard = [$flatButtons];

    $params = [
        'reply_markup' => json_encode([
            'inline_keyboard' => $keyboard,
        ], JSON_UNESCAPED_UNICODE),
    ];

    if (!empty($test['image_file_id'])) {
        sendPhoto($chat_id, (string)$test['image_file_id']);
    }

    sendMessage($chat_id, $text, $params);

    return true;
}

function processTestAnswer($uid, $answerIndex, ?int $questionIndex = null): bool
{
    if (isTestSessionExpired($uid)) {
        return false;
    }

    $session = getCurrentTestSession($uid);

    if (empty($session)) {
        return false;
    }

    $current = isset($session['current']) ? (int)$session['current'] : 0;

    // Eski xabardagi tugma bosilgan bo'lsa (savol raqami mos kelmasa) e'tibor bermaymiz
    if ($questionIndex !== null && $questionIndex !== $current) {
        return false;
    }

    if (!isset($session['answers'][$current])) {
        return false;
    }

    $currentAnswer = $session['answers'][$current];

    $shownCount = isset($currentAnswer['shown_options']) && is_array($currentAnswer['shown_options'])
        ? count($currentAnswer['shown_options'])
        : 0;

    if ((int)$answerIndex < 0 || (int)$answerIndex >= $shownCount) {
        return false;
    }

    $correctIndex = isset($currentAnswer['correct_index']) ? (int)$currentAnswer['correct_index'] : -1;

    $session['answers'][$current]['user_answer_index'] = (int)$answerIndex;

    if ((int)$answerIndex === $correctIndex) {
        $session['correct'] = isset($session['correct']) ? ((int)$session['correct'] + 1) : 1;
    }

    $session['current'] = $current + 1;
    saveCurrentTestSession($uid, $session);

    return true;
}

function getResultFile($uid): string
{
    return RESULTS_PATH . '/' . $uid . '.json';
}

function getUserResults($uid): array
{
    $row = dbFetchOne('SELECT tests_json FROM user_results WHERE user_id = :user_id LIMIT 1', [
        'user_id' => (string)$uid,
    ]);

    if (empty($row)) {
        return ['tests' => []];
    }

    $tests = dbJsonDecode($row['tests_json'] ?? null, []);

    return [
        'tests' => is_array($tests) ? $tests : [],
    ];
}

function saveUserResults($uid, $data): bool
{
    $tests = [];
    if (is_array($data) && isset($data['tests']) && is_array($data['tests'])) {
        $tests = array_values($data['tests']);
    }

    return dbExecute(
        'INSERT INTO user_results (user_id, tests_json, updated_at)
         VALUES (:user_id, :tests_json, :updated_at)
         ON DUPLICATE KEY UPDATE tests_json = VALUES(tests_json), updated_at = VALUES(updated_at)',
        [
            'user_id' => (string)$uid,
            'tests_json' => dbJsonEncode($tests),
            'updated_at' => date('Y-m-d H:i:s'),
        ]
    );
}

function saveTestResult($uid, $result): bool
{
    $data = getUserResults($uid);
    $data['tests'][] = $result;

    return saveUserResults($uid, $data);
}

function sendLongMessage($chat_id, string $text, int $limit = 3800): void
{
    if (mb_strlen($text) <= $limit) {
        sendMessage($chat_id, $text);
        return;
    }

    $blocks = explode("\n\n", $text);
    $chunk = '';

    foreach ($blocks as $block) {
        // Bitta blokning o'zi juda uzun bo'lsa, qattiq bo'lamiz
        while (mb_strlen($block) > $limit) {
            if ($chunk !== '') {
                sendMessage($chat_id, $chunk);
                $chunk = '';
            }

            sendMessage($chat_id, mb_substr($block, 0, $limit));
            $block = mb_substr($block, $limit);
        }

        $candidate = $chunk === '' ? $block : $chunk . "\n\n" . $block;

        if (mb_strlen($candidate) > $limit) {
            sendMessage($chat_id, $chunk);
            $chunk = $block;
        } else {
            $chunk = $candidate;
        }
    }

    if (trim($chunk) !== '') {
        sendMessage($chat_id, $chunk);
    }
}

function finishTest($chat_id, $uid, $timedOut = false): bool
{
    $session = getCurrentTestSession($uid);

    if (empty($session)) {
        return false;
    }

    $total = isset($session['questions']) && is_array($session['questions']) ? count($session['questions']) : 0;
    $correct = isset($session['correct']) ? (int)$session['correct'] : 0;

    if ($total <= 0) {
        clearCurrentTestSession($uid);
        sendMessage($chat_id, tests_t($uid, 'test_not_found'));
        return false;
    }

    $settings = getTestSettings();
    $percent = round(($correct / $total) * 100, 2);
    $passed = (!$timedOut && $percent >= $settings['passing_percent']);

    $startedAt = isset($session['started_at']) ? (int)$session['started_at'] : time();
    $spent = time() - $startedAt;
    if ($spent < 0) {
        $spent = 0;
    }

    $minutes = floor($spent / 60);
    $seconds = $spent % 60;
    $spentText = sprintf('%02d:%02d', $minutes, $seconds);

    $lesson_id = isset($session['lesson_id']) ? (string)$session['lesson_id'] : null;
    $course_id = isset($session['course_id']) ? (string)$session['course_id'] : null;

    saveTestResult($uid, [
        'course_id' => $course_id,
        'lesson_id' => $lesson_id,
        'score' => $percent,
        'correct' => $correct,
        'total' => $total,
        'passed' => $passed,
        'timed_out' => $timedOut,
        'spent_seconds' => $spent,
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    $nextLesson = [];

    if ($passed && !empty($lesson_id)) {
        markLessonTestPassed($uid, $lesson_id);

        if (!empty($course_id)) {
            $lesson = getLesson($lesson_id);

            if (!empty($lesson) && isset($lesson['order'])) {
                $nextLesson = getNextLessonByCurrent($course_id, (int)$lesson['order']);
            }
        }

        if (!empty($nextLesson['id'])) {
            setLastLessonId($uid, $nextLesson['id']);
        }
    }

    $text = tests_t($uid, 'test_result') . "\n\n";
    $text .= '✅ ' . tests_t($uid, 'correct_answers') . ": {$correct}/{$total}\n";
    $text .= '📊 ' . tests_t($uid, 'percent') . ": {$percent}%\n";
    $text .= '⏱ ' . tests_t($uid, 'time_spent') . ": {$spentText}\n\n";

    if ($timedOut) {
        $text .= tests_t($uid, 'test_timeout');
    } elseif ($passed) {
        $text .= tests_t($uid, 'test_passed');
    } else {
        $text .= tests_t($uid, 'test_failed');
    }

    if ($passed) {
        if (!empty($nextLesson)) {
            $nextTitle = getLessonTitleByLang($nextLesson, getUserLang($uid));
            $text .= "\n\n🔓 " . tests_t($uid, 'next_lesson_opened') . ': <b>' . escapeHtml($nextTitle) . '</b>';
        } else {
            if (!empty($course_id) && function_exists('markCourseCompleted')) {
                markCourseCompleted($uid, $course_id);
            }

            $text .= "\n\n" . tests_t($uid, 'all_course_tests_passed');
        }
    }

    if ($settings['show_detailed_results'] && isset($session['answers']) && is_array($session['answers'])) {
        $text .= "\n\n";
        $labels = ['A', 'B', 'C', 'D', 'E', 'F'];

        foreach ($session['answers'] as $idx => $answerData) {
            $test = getTest($answerData['test_id'] ?? '');

            if (empty($test)) {
                continue;
            }

            $question = getTestQuestionByLang($test, getUserLang($uid));
            $correctIndex = isset($answerData['correct_index']) ? (int)$answerData['correct_index'] : -1;
            $userAnswerIndex = isset($answerData['user_answer_index']) ? $answerData['user_answer_index'] : null;

            $userLabel = ($userAnswerIndex !== null && isset($labels[$userAnswerIndex])) ? $labels[$userAnswerIndex] : '-';
            $correctLabel = ($correctIndex !== null && isset($labels[$correctIndex])) ? $labels[$correctIndex] : '-';

            $text .= ($idx + 1) . "-savol\n";
            $text .= escapeHtml($question) . "\n";
            $text .= tests_t($uid, 'your_answer') . ": {$userLabel}\n";
            $text .= tests_t($uid, 'correct_answer') . ": {$correctLabel}\n";
            $text .= ($userAnswerIndex !== null && (int)$userAnswerIndex === $correctIndex) ? "✅\n\n" : "❌\n\n";
        }
    }

    sendLongMessage($chat_id, $text);
    clearCurrentTestSession($uid);

    return true;
}

function deleteTestsByLesson($lesson_id): bool
{
    return dbExecute('DELETE FROM tests WHERE lesson_id = :lesson_id', [
        'lesson_id' => (string)$lesson_id,
    ]);
}

function updateTestQuestion($test_id, $question, $options, $correct_index, $image = null): bool
{
    $test = getTest($test_id);

    if (empty($test)) {
        return false;
    }

    $options_uz = array_values(is_array($options) ? $options : []);
    $options_uz_cyrl = [];

    foreach ($options_uz as $opt) {
        $options_uz_cyrl[] = latinToCyrillic((string)$opt);
    }

    $test['question_uz'] = (string)$question;
    $test['question_uz_cyrl'] = latinToCyrillic((string)$question);
    $test['options_uz'] = $options_uz;
    $test['options_uz_cyrl'] = $options_uz_cyrl;
    $test['correct_index'] = (int)$correct_index;
    $test['image_file_id'] = $image;
    $test['updated_at'] = date('Y-m-d H:i:s');

    return saveTest($test_id, $test);
}
