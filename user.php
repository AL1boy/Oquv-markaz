<?php

function handleUserMessage($text, $step)
{
    global $uid, $cid, $message;

    if (!$uid || !$cid) {
        return false;
    }
    if (isUserBlocked($uid)) {
    sendMessage($cid, t($uid, 'user_blocked'));
    return true;
}
    if (enforceForceSub($cid, $uid)) {
    return true;
}
    if ($text === '/start') {
        clearUserStep($uid);
        clearTemp($uid);

        $user = getUser($uid);
        $lang = isset($user['lang']) ? $user['lang'] : null;

        if (!$lang || !array_key_exists($lang, AVAILABLE_LANGUAGES)) {
            sendLanguageMenu($cid, $uid);
            return true;
        }

        sendMainMenu($cid, $uid);
        return true;
    }

    // =======================
    // Til tanlash
    // =======================

    if ($step === 'choose_language') {
        if ($text === "🇺🇿 O'zbekcha") {
            setUserLang($uid, 'uz');
            clearUserStep($uid);
            sendMainMenu($cid, $uid);
            return true;
        }

        if ($text === "🇺🇿 Ўзбекча") {
            setUserLang($uid, 'uz_cyrl');
            clearUserStep($uid);
            sendMainMenu($cid, $uid);
            return true;
        }

        sendLanguageMenu($cid, $uid);
        return true;
    }

    // =======================
    // Menyu buyruqlari
    // =======================

    if ($text === t($uid, 'menu_profile')) {
        sendUserProfile($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'menu_settings')) {
        sendUserSettingsMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'settings_lang')) {
        setUserStep($uid, 'choose_language');
        sendLanguageMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'menu_courses')) {
        sendUserCoursesList($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'menu_lessons')) {
        sendUserLessonsList($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'menu_course_channel')) {
        sendCurrentCourseChannel($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'menu_tests')) {
        $courseId = getCurrentCourse($uid);

        if (!$courseId) {
            sendMainMenu($cid, $uid);
            return true;
        }

        $lessonId = getLastLessonId($uid);

        if (!$lessonId) {
            $firstLesson = getFirstLessonByCourse($courseId);

            if (empty($firstLesson)) {
                sendMessage($cid, t($uid, 'course_has_no_lessons'));
                return true;
            }

            $lessonId = $firstLesson['id'];
            setLastLessonId($uid, $lessonId);
        }

        $currentLesson = getLesson($lessonId);

        if (empty($currentLesson)) {
            sendMessage($cid, t($uid, 'lesson_not_found'));
            return true;
        }

        if (function_exists('hasPassedLessonTest') && hasPassedLessonTest($uid, $currentLesson['id'])) {
            sendMessage($cid, t($uid, 'test_already_passed'));
            return true;
        }

        $tests = getTestsByLesson($currentLesson['id']);

        if (empty($tests)) {
            sendMessage($cid, t($uid, 'lesson_has_no_test'));
            return true;
        }

        startTestSession($uid, $courseId, $currentLesson['id'], $tests);
        sendNextQuestion($cid, $uid);

        return true;
    }

    if ($text === t($uid, 'menu_support')) {
    setUserStep($uid, 'support_waiting_message');
    sendMessage($cid, t($uid, 'support_prompt'));
    return true;
}

    if ($text === t($uid, 'back')) {
        clearTemp($uid);
        clearUserStep($uid);
        sendMainMenu($cid, $uid);
        return true;
    }

    // =======================
    // To‘lov uchun chek kutish
    // =======================
if ($step === 'support_waiting_message') {
    sendSupportRequestToAdmins($uid, $cid, $message);

    clearUserStep($uid);
    clearTemp($uid);

    sendMessage($cid, t($uid, 'support_sent'));
    sendMainMenu($cid, $uid);
    return true;
}

    if ($step === 'waiting_payment_check') {
        if (isset($message->photo) && is_array($message->photo) && !empty($message->photo)) {
            $temp = getTemp($uid);
            $course_id = isset($temp['selected_course_id']) ? $temp['selected_course_id'] : null;

            if (!$course_id) {
                sendMainMenu($cid, $uid);
                return true;
            }

            $photo = end($message->photo);
            $file_id = isset($photo->file_id) ? $photo->file_id : null;
            $file_unique_id = isset($photo->file_unique_id) ? $photo->file_unique_id : null;

            if (!$file_id) {
                sendMessage($cid, t($uid, 'payment_check_send_as_photo'));
                return true;
            }

            $payment = createPayment($uid, $course_id, $file_id, $file_unique_id);

            if (empty($payment)) {
                sendMessage($cid, t($uid, 'payment_create_error'));
                return true;
            }

            sendPaymentToAdmins($payment);

            clearUserStep($uid);
            clearTemp($uid);

            sendMessage($cid, t($uid, 'payment_wait'));
            sendMainMenu($cid, $uid);
            return true;
        }

        sendMessage($cid, t($uid, 'payment_check_send_as_photo'));
        return true;
    }

    // =======================
    // Dars tugmasi bo‘yicha ochish
    // =======================

    if (tryOpenLessonByText($cid, $uid, $text) === true) {
        return true;
    }

    sendMainMenu($cid, $uid);
    return true;
}

function sendLanguageMenu($chat_id, $uid)
{
    setUserStep($uid, 'choose_language');

    $keyboard = [
        [['text' => "🇺🇿 O'zbekcha"]],
        [['text' => "🇺🇿 Ўзбекча"]],
    ];

    sendMessage($chat_id, "Tilni tanlang / Тилни танланг", [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true,
            'one_time_keyboard' => true
        ])
    ]);
}

function sendMainMenu($chat_id, $uid)
{
    $currentCourseId = getCurrentCourse($uid);
    $hasCurrentCourse = !empty($currentCourseId);

    if ($hasCurrentCourse) {
        $keyboard = [
            [['text' => t($uid, 'menu_lessons')]],
            [['text' => t($uid, 'menu_course_channel')], ['text' => t($uid, 'menu_tests')]],
            [['text' => t($uid, 'menu_profile')], ['text' => t($uid, 'menu_settings')]],
            [['text' => t($uid, 'menu_support')]]
        ];
    } else {
        $keyboard = [
            [['text' => t($uid, 'menu_courses')]],
            [['text' => t($uid, 'menu_profile')], ['text' => t($uid, 'menu_settings')]],
            [['text' => t($uid, 'menu_support')]]
        ];
    }

    if (isAdmin($uid)) {
        $keyboard[] = [['text' => '🧰 Admin Panel']];
    }

    sendMessage($chat_id, t($uid, 'start_text'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendUserSettingsMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'settings_lang')]],
        [['text' => t($uid, 'back')]]
    ];

    sendMessage($chat_id, t($uid, 'menu_settings'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendUserProfile($chat_id, $uid)
{
    $user = getUser($uid);

    $name = escapeHtml(isset($user['name']) ? $user['name'] : '-');
    $username = !empty($user['username']) ? '@' . escapeHtml($user['username']) : '-';
    $courses = count(isset($user['purchased_courses']) ? $user['purchased_courses'] : []);
    $completedLessons = count(isset($user['completed_lessons']) ? $user['completed_lessons'] : []);
    $passedTests = count(isset($user['passed_tests']) ? $user['passed_tests'] : []);
    $currentCourseId = getCurrentCourse($uid);

    $text = t($uid, 'profile_text') . "\n\n";
    $text .= "🆔 ID: <code>{$uid}</code>\n";
    $text .= "👤 {$name}\n";
    $text .= "🔗 {$username}\n";
    $text .= "📚 Kurslar: {$courses}\n";
    $text .= "📖 Tugatilgan darslar: {$completedLessons}\n";
    $text .= "📝 O'tilgan testlar: {$passedTests}\n";

    if (!empty($currentCourseId)) {
        $course = getCourse($currentCourseId);

        if (!empty($course)) {
            $courseName = escapeHtml(getCourseNameByLang($course, getUserLang($uid)));
            $text .= "🎯 " . t($uid, 'current_course_label') . ": <b>{$courseName}</b>\n";
        }
    }

    $keyboard = [
        [['text' => t($uid, 'back')]]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendUserCoursesList($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $text = t($uid, 'user_courses_title') . "\n\n";
    $inline = [];

    foreach ($courses as $index => $course) {
        $name = getCourseNameByLang($course, $lang);
        $price = isset($course['price']) ? $course['price'] : '-';

        $text .= ($index + 1) . ". " . escapeHtml($name) . "\n";

        $inline[] = [
            [
                'text' => ($index + 1) . ". 💳 " . $price,
                'callback_data' => 'course_view_' . $course['id']
            ]
        ];
    }

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}

function sendSingleCourseView($chat_id, $uid, $course)
{
    $lang = getUserLang($uid);

    $name = escapeHtml(getCourseNameByLang($course, $lang));
    $description = escapeHtml(getCourseDescriptionByLang($course, $lang));
    $price = escapeHtml(isset($course['price']) ? $course['price'] : '-');

    $text = "📚 <b>{$name}</b>\n\n";
    $text .= "📝 {$description}\n\n";
    $text .= "💳 <b>" . t($uid, 'course_price_label') . ":</b> {$price}";

    $inline = [
        [
            ['text' => t($uid, 'user_buy_course'), 'callback_data' => 'buy_course_' . $course['id']]
        ],
        [
            ['text' => '🔙 ' . t($uid, 'back'), 'callback_data' => 'user_courses_back']
        ]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}

function sendCoursePaymentInfo($chat_id, $uid, $course)
{
    $settings = getSettings();

    $lang = getUserLang($uid);
    $name = escapeHtml(getCourseNameByLang($course, $lang));

    $cardNumber = escapeHtml(isset($settings['card_number']) ? $settings['card_number'] : '');
    $cardHolder = escapeHtml(isset($settings['card_holder']) ? $settings['card_holder'] : '');
    $coursePrice = escapeHtml(isset($course['price']) ? $course['price'] : '');

    $text = "💳 <b>{$name}</b>\n\n";
    $text .= "💰 " . t($uid, 'course_price_label') . ": <b>{$coursePrice}</b>\n\n";
    $text .= "🏦 " . t($uid, 'payment_card_number') . ": <code>{$cardNumber}</code>\n";
    $text .= "👤 " . t($uid, 'payment_card_holder') . ": <b>{$cardHolder}</b>\n\n";
    $text .= t($uid, 'payment_send_check');

    setUserStep($uid, 'waiting_payment_check');
    saveTemp($uid, [
        'selected_course_id' => $course['id']
    ]);

    $inline = [
        [
            ['text' => '🔙 ' . t($uid, 'back'), 'callback_data' => 'user_courses_back']
        ]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}

function sendCurrentCourseChannel($chat_id, $uid)
{
    $courseId = getCurrentCourse($uid);

    if (empty($courseId)) {
        sendMainMenu($chat_id, $uid);
        return;
    }

    $course = getCourse($courseId);

    if (empty($course)) {
        sendMainMenu($chat_id, $uid);
        return;
    }

    $link = isset($course['invite_link']) ? $course['invite_link'] : '';

    if (empty($link)) {
        sendMessage($chat_id, t($uid, 'course_channel_not_ready'));
        return;
    }

    $text = t($uid, 'course_channel_text');

    $inline = [
        [
            ['text' => '📡 ' . t($uid, 'menu_course_channel'), 'url' => $link]
        ]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}

function sendUserLessonsList($chat_id, $uid)
{
    $courseId = getCurrentCourse($uid);

    if (empty($courseId)) {
        sendMainMenu($chat_id, $uid);
        return;
    }

    $course = getCourse($courseId);
    $lessons = getLessonsByCourse($courseId);

    if (empty($course)) {
        sendMainMenu($chat_id, $uid);
        return;
    }

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $courseName = escapeHtml(getCourseNameByLang($course, $lang));

    $text = "📖 <b>{$courseName}</b>\n\n";
    $keyboard = [];

    foreach ($lessons as $lesson) {
        $rawTitle = getLessonTitleByLang($lesson, $lang);
        $title = escapeHtml($rawTitle);
        $lessonId = $lesson['id'];
        $order = isset($lesson['order']) ? (int)$lesson['order'] : 0;

        $isPassed = hasPassedLessonTest($uid, $lessonId);
        $isOpen = false;

        if ($order === 1) {
            $isOpen = true;
        } else {
            $prevLesson = getNextLessonByCurrent($courseId, $order - 2);

            if (!empty($prevLesson) && hasPassedLessonTest($uid, $prevLesson['id'])) {
                $isOpen = true;
            }
        }

        if ($isPassed) {
            $text .= "✅ {$order}. {$title}\n";
            $keyboard[] = [['text' => "📖 {$order}. {$rawTitle}"]];
        } elseif ($isOpen) {
            $text .= "🟢 {$order}. {$title}\n";
            $keyboard[] = [['text' => "📖 {$order}. {$rawTitle}"]];
        } else {
            $text .= "🔒 {$order}. {$title}\n";
        }
    }

    $keyboard[] = [['text' => t($uid, 'back')]];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function tryOpenLessonByText($chat_id, $uid, $text)
{
    $courseId = getCurrentCourse($uid);

    if (empty($courseId) || empty($text)) {
        return false;
    }

    $lessons = getLessonsByCourse($courseId);
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        // Tugma matni HTML emas, shuning uchun escape qilinmaydi
        $title = getLessonTitleByLang($lesson, $lang);
        $buttonText = "📖 " . $lesson['order'] . ". " . $title;

        if ($text === $buttonText) {
            if (!isLessonOpenForUser($uid, $courseId, $lesson)) {
               sendMessage($chat_id, t($uid, 'lesson_locked'));
                return true;
            }

            sendSingleLessonView($chat_id, $uid, $lesson);
            return true;
        }
    }

    return false;
}

function isLessonOpenForUser($uid, $courseId, $lesson)
{
    $lessonId = isset($lesson['id']) ? $lesson['id'] : null;
    $order = isset($lesson['order']) ? (int)$lesson['order'] : 0;

    if (!$lessonId || $order <= 0) {
        return false;
    }

    // 1-dars har doim ochiq
    if ($order === 1) {
        return true;
    }

    // Bu dars testi o'tilgan bo'lsa ham ochiq
    if (hasPassedLessonTest($uid, $lessonId)) {
        return true;
    }

    // Oldingi dars testi o'tilgan bo'lsa ochiq
    $prevLesson = getNextLessonByCurrent($courseId, $order - 2);

    if (!empty($prevLesson) && !empty($prevLesson['id'])) {
        if (hasPassedLessonTest($uid, $prevLesson['id'])) {
            return true;
        }
    }

    return false;
}

function sendSingleLessonView($chat_id, $uid, $lesson)
{
    $lang = getUserLang($uid);
    $title = escapeHtml(getLessonTitleByLang($lesson, $lang));
    $content = escapeHtml(getLessonContentByLang($lesson, $lang));

    $text = "📖 <b>{$title}</b>\n\n";
    $text .= $content;

    sendMessage($chat_id, $text);

    if (!empty($lesson['video_file_id'])) {
        bot('sendVideo', [
            'chat_id' => $chat_id,
            'video' => $lesson['video_file_id']
        ]);
    }

    // faqat oxirgi ochilgan darsni saqlaymiz
    setLastLessonId($uid, $lesson['id']);
}
