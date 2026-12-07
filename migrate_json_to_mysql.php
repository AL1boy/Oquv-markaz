<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/systems/users.php';
require_once __DIR__ . '/systems/step.php';
require_once __DIR__ . '/systems/temp.php';
require_once __DIR__ . '/systems/courses.php';
require_once __DIR__ . '/systems/lessons.php';
require_once __DIR__ . '/systems/payments.php';
require_once __DIR__ . '/systems/tests.php';
require_once __DIR__ . '/systems/support.php';

ensureProjectDirectories();
ensureProjectFiles();

function readJsonFile(string $path, array $default = []): array
{
    if (!is_file($path)) {
        return $default;
    }

    $data = json_decode((string)file_get_contents($path), true);

    return is_array($data) ? $data : $default;
}

$settings = readJsonFile(DATA_PATH . '/settings.json', DEFAULT_SETTINGS);
foreach ($settings as $key => $value) {
    updateSetting((string)$key, $value);
}

$admins = readJsonFile(DATA_PATH . '/admins.json', []);
foreach ($admins as $adminId) {
    addAdminId((string)$adminId);
}

$stats = readJsonFile(DATA_PATH . '/stats.json', DEFAULT_STATS);
saveStats(array_merge(DEFAULT_STATS, $stats));

foreach (glob(COURSES_PATH . '/*.json') ?: [] as $file) {
    $course = readJsonFile($file, []);
    if (!empty($course['id'])) {
        saveCourse((string)$course['id'], $course);
    }
}

foreach (glob(LESSONS_PATH . '/*.json') ?: [] as $file) {
    $lesson = readJsonFile($file, []);
    if (!empty($lesson['id'])) {
        saveLesson((string)$lesson['id'], $lesson);
    }
}

foreach (glob(TESTS_PATH . '/*.json') ?: [] as $file) {
    $test = readJsonFile($file, []);
    if (!empty($test['id'])) {
        saveTest((string)$test['id'], $test);
    }
}

$steps = [];
foreach (glob(STEPS_PATH . '/*.txt') ?: [] as $file) {
    $steps[pathinfo($file, PATHINFO_FILENAME)] = trim((string)file_get_contents($file));
}

foreach (glob(USERS_PATH . '/*.json') ?: [] as $file) {
    $user = readJsonFile($file, []);
    if (empty($user['id'])) {
        continue;
    }

    $uid = (string)$user['id'];

    if (isset($steps[$uid]) && $steps[$uid] !== '') {
        $user['step'] = $steps[$uid];
    }

    saveUser($uid, $user);
}

foreach (glob(PAYMENTS_PATH . '/*.json') ?: [] as $file) {
    $payment = readJsonFile($file, []);
    if (!empty($payment['id'])) {
        savePayment((string)$payment['id'], $payment);
    }
}

foreach (glob(TEMP_PATH . '/*.json') ?: [] as $file) {
    $uid = pathinfo($file, PATHINFO_FILENAME);
    saveTemp($uid, readJsonFile($file, []));
}

$resultsDir = RESULTS_PATH;
foreach (glob($resultsDir . '/*.json') ?: [] as $file) {
    $uid = pathinfo($file, PATHINFO_FILENAME);
    saveUserResults($uid, readJsonFile($file, ['tests' => []]));
}

$supportDir = DATA_PATH . '/support';
foreach (glob($supportDir . '/*.json') ?: [] as $file) {
    $support = readJsonFile($file, []);
    if (!empty($support['id'])) {
        saveSupportRequest((string)$support['id'], $support);
    }
}

recountPaymentStats();

echo "Migration completed.\n";
