<?php

function handleAdminMessage($text, $step)
{
    global $uid, $cid, $message;

    if (!$uid || !$cid) {
        return false;
    }

    if ($text === '/admin' || $text === '🧰 Admin Panel' || $text === '🧰 Admin panel') {
        if (!isAdmin($uid)) {
            sendMessage($cid, t($uid, 'not_admin'));
            return true;
        }

        setUserRole($uid, 'admin');
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminMainMenu($cid, $uid);
        return true;
    }

    if (!isAdmin($uid)) {
        return false;
    }

    $user = getUser($uid);
    $role = isset($user['role']) ? $user['role'] : 'user';

    if ($role !== 'admin') {
        return false;
    }

    if ($text === t($uid, 'admin_exit')) {
        setUserRole($uid, 'user');
        clearUserStep($uid);
        clearTemp($uid);
        sendMainMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'back')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminMainMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'admin_stats')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminStats($cid, $uid);
        return true;
    }
    
    if ($text === t($uid, 'admin_backups')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminBackupMenu($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_backup_run_now')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendMessage($cid, t($uid, 'admin_backup_running'));
    runAdminBackupNow($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_backup_logs')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminBackupLogs($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_backup_files')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminBackupFiles($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_backup_send_latest')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendLatestBackupToAdminChat($cid, $uid);
    return true;
}
    if ($text === t($uid, 'admin_force_sub')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminForceSubView($cid, $uid);
    return true;
}

if ($step === 'admin_force_sub_add_channel') {
    $result = addForceSubChannelFromMessage($message);

    if ($result === 'invalid_forward') {
        sendMessage($cid, t($uid, 'force_sub_invalid_forward'));
        return true;
    }

    if ($result === 'exists') {
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'force_sub_channel_exists'));
        sendAdminForceSubView($cid, $uid);
        return true;
    }

    if ($result === 'bot_not_admin') {
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'force_sub_bot_not_admin'));
        sendAdminForceSubView($cid, $uid);
        return true;
    }

    clearUserStep($uid);
    sendMessage($cid, t($uid, 'force_sub_channel_added'));
    sendAdminForceSubView($cid, $uid);
    return true;
}
    // =======================
    // Kurslar bo‘limi
    // =======================

    if ($text === t($uid, 'admin_courses')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminCoursesMenu($cid, $uid);
        return true;
    }
    
    if ($text === t($uid, 'admin_delete_course')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_select_course_for_delete');
    sendAdminDeleteCoursesMenu($cid, $uid);
    return true;
}
    
    if ($text === t($uid, 'admin_add_course')) {
        clearTemp($uid);
        setUserStep($uid, 'admin_add_course_name');
        sendMessage($cid, t($uid, 'ask_course_name'));
        return true;
    }

    if ($text === t($uid, 'admin_courses_list')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminCoursesList($cid, $uid);
        return true;
    }
    if ($text === t($uid, 'admin_edit_course')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_select_course_for_edit');
    sendAdminEditCoursesMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_select_course_for_edit') {
    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminEditCoursesMenu($cid, $uid);
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_course_id'] = $course_id;
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_course_name');
    sendMessage($cid, t($uid, 'ask_edit_course_name'));
    return true;
}

    if ($step === 'admin_edit_course_name') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_edit_course_name'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_course_name_uz'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_course_description');
    sendMessage($cid, t($uid, 'ask_edit_course_description'));
    return true;
}
    
    if ($step === 'admin_edit_course_description') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_edit_course_description'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_course_description_uz'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_course_price');
    sendMessage($cid, t($uid, 'ask_edit_course_price'));
    return true;
}

    if ($step === 'admin_edit_course_price') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_edit_course_price'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_course_price'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_course_channel');

    $keyboard = [
        [['text' => t($uid, 'skip')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($cid, t($uid, 'ask_edit_course_channel_or_skip'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
    return true;
}

    if ($step === 'admin_edit_course_channel') {
    $temp = getTemp($uid);
    $course_id = isset($temp['edit_course_id']) ? $temp['edit_course_id'] : null;

    if (!$course_id) {
        clearTemp($uid);
        clearUserStep($uid);
        sendAdminCoursesMenu($cid, $uid);
        return true;
    }

    $course = getCourse($course_id);

    if (empty($course)) {
        clearTemp($uid);
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'course_update_failed'));
        return true;
    }

    $extra = [
        'channel_id' => isset($course['channel_id']) ? $course['channel_id'] : null,
        'channel_title' => isset($course['channel_title']) ? $course['channel_title'] : '',
        'channel_username' => isset($course['channel_username']) ? $course['channel_username'] : null,
        'invite_link' => isset($course['invite_link']) ? $course['invite_link'] : '',
    ];

    if ($text === t($uid, 'skip')) {
        // eski kanal saqlanadi
    } else {
        if (!isset($message->forward_from_chat)) {
            sendMessage($cid, t($uid, 'ask_edit_course_channel_or_skip'));
            return true;
        }

        $chat = $message->forward_from_chat;
        $channel_id = isset($chat->id) ? $chat->id : null;
        $channel_title = isset($chat->title) ? $chat->title : '';
        $channel_username = isset($chat->username) ? $chat->username : null;

        if (!$channel_id) {
            sendMessage($cid, t($uid, 'channel_not_found'));
            return true;
        }

        $me = bot('getMe');
        $bot_id = isset($me['result']['id']) ? $me['result']['id'] : null;

        if (!$bot_id) {
            sendMessage($cid, t($uid, 'bot_info_error'));
            return true;
        }

        $member = bot('getChatMember', [
            'chat_id' => $channel_id,
            'user_id' => $bot_id
        ]);

        $status = isset($member['result']['status']) ? $member['result']['status'] : null;

        if ($status !== 'administrator' && $status !== 'creator') {
            sendMessage($cid, t($uid, 'bot_not_admin_in_channel'));
            return true;
        }

        $invite_link = createCourseJoinRequestLink($channel_id);

        $extra = [
            'channel_id' => $channel_id,
            'channel_title' => $channel_title,
            'channel_username' => $channel_username,
            'invite_link' => $invite_link,
        ];
    }

    $updated = updateCourse(
        $course_id,
        isset($temp['edit_course_name_uz']) ? $temp['edit_course_name_uz'] : '',
        isset($temp['edit_course_description_uz']) ? $temp['edit_course_description_uz'] : '',
        isset($temp['edit_course_price']) ? $temp['edit_course_price'] : '',
        $extra
    );

    clearUserStep($uid);
    clearTemp($uid);

    if ($updated) {
        sendMessage($cid, t($uid, 'course_updated_success'));
    } else {
        sendMessage($cid, t($uid, 'course_update_failed'));
    }

    sendAdminCoursesMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_select_course_for_delete') {
    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminDeleteCoursesMenu($cid, $uid);
        return true;
    }

    if (deleteCourse($course_id)) {
        sendMessage($cid, t($uid, 'course_deleted_success'));
    } else {
        sendMessage($cid, t($uid, 'course_delete_failed'));
    }

    clearUserStep($uid);
    clearTemp($uid);
    sendAdminCoursesMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_add_course_name') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_course_name'));
            return true;
        }

        saveTemp($uid, [
            'course_name_uz' => trim((string)$text)
        ]);

        setUserStep($uid, 'admin_add_course_description');
        sendMessage($cid, t($uid, 'ask_course_description'));
        return true;
    }

    if ($step === 'admin_add_course_description') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_course_description'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['course_description_uz'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_add_course_price');
        sendMessage($cid, t($uid, 'ask_course_price'));
        return true;
    }

    if ($step === 'admin_add_course_price') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_course_price'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['course_price'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_add_course_channel');
        sendMessage($cid, t($uid, 'ask_course_channel_forward'));
        return true;
    }

    if ($step === 'admin_add_course_channel') {
        if (!isset($message->forward_from_chat)) {
            sendMessage($cid, t($uid, 'ask_course_channel_forward'));
            return true;
        }

        $chat = $message->forward_from_chat;
        $channel_id = isset($chat->id) ? $chat->id : null;
        $channel_title = isset($chat->title) ? $chat->title : '';
        $channel_username = isset($chat->username) ? $chat->username : null;

        if (!$channel_id) {
            sendMessage($cid, t($uid, 'channel_not_found'));
            return true;
        }

        $me = bot('getMe');
        $bot_id = isset($me['result']['id']) ? $me['result']['id'] : null;

        if (!$bot_id) {
            sendMessage($cid, t($uid, 'bot_info_error'));
            return true;
        }

        $member = bot('getChatMember', [
            'chat_id' => $channel_id,
            'user_id' => $bot_id
        ]);

        $status = isset($member['result']['status']) ? $member['result']['status'] : null;

        if ($status !== 'administrator' && $status !== 'creator') {
            sendMessage($cid, t($uid, 'bot_not_admin_in_channel'));
            return true;
        }

        $invite_link = createCourseJoinRequestLink($channel_id);

        $temp = getTemp($uid);

        $course = createCourse(
            isset($temp['course_name_uz']) ? $temp['course_name_uz'] : '',
            isset($temp['course_description_uz']) ? $temp['course_description_uz'] : '',
            isset($temp['course_price']) ? $temp['course_price'] : '',
            [
                'channel_id' => $channel_id,
                'channel_title' => $channel_title,
                'channel_username' => $channel_username,
                'invite_link' => $invite_link
            ]
        );

        clearTemp($uid);
        clearUserStep($uid);

        $lang = getUserLang($uid);
        $courseName = getCourseNameByLang($course, $lang);

        $msg = t($uid, 'course_added_success_full') . "\n\n";
        $msg .= "📚 <b>{$courseName}</b>\n";
        $msg .= "💳 " . (isset($course['price']) ? $course['price'] : '-') . "\n";
        $msg .= "📡 " . $channel_title;

        if (!empty($invite_link)) {
            $msg .= "\n🔗 " . $invite_link;
        }

        sendMessage($cid, $msg);
        sendAdminCoursesMenu($cid, $uid);
        return true;
    }

    // =======================
    // Darslar bo‘limi
    // =======================

    if ($text === t($uid, 'admin_lessons')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminLessonCoursesMenu($cid, $uid);
        return true;
    }

    if ($step === 'admin_select_course_for_lessons') {
        $course_id = findCourseIdByAdminButton($uid, $text);

        if (!$course_id) {
            sendAdminLessonCoursesMenu($cid, $uid);
            return true;
        }

        clearUserStep($uid);
        saveTemp($uid, [
            'lesson_course_id' => $course_id
        ]);

        sendAdminLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    if ($text === t($uid, 'admin_add_lesson')) {
        $temp = getTemp($uid);
        $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

        if (!$course_id) {
            sendAdminLessonCoursesMenu($cid, $uid);
            return true;
        }

        setUserStep($uid, 'admin_add_lesson_title');
        sendMessage($cid, t($uid, 'ask_lesson_title'));
        return true;
    }

    if ($text === t($uid, 'admin_lessons_list')) {
        $temp = getTemp($uid);
        $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

        if (!$course_id) {
            sendAdminLessonCoursesMenu($cid, $uid);
            return true;
        }

        sendAdminLessonsList($cid, $uid, $course_id);
        return true;
    }
    if ($text === t($uid, 'admin_delete_lesson')) {
    $temp = getTemp($uid);
    $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

    if (!$course_id) {
        sendAdminLessonCoursesMenu($cid, $uid);
        return true;
    }

    setUserStep($uid, 'admin_select_lesson_for_delete');
    sendAdminDeleteLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($text === t($uid, 'admin_edit_lesson')) {
    $temp = getTemp($uid);
    $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

    if (!$course_id) {
        sendAdminLessonCoursesMenu($cid, $uid);
        return true;
    }

    setUserStep($uid, 'admin_select_lesson_for_edit');
    sendAdminEditLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($step === 'admin_edit_lesson_video') {
    $temp = getTemp($uid);
    $lesson_id = isset($temp['edit_lesson_id']) ? $temp['edit_lesson_id'] : null;

    if (!$lesson_id) {
        clearTemp($uid);
        clearUserStep($uid);
        sendAdminMainMenu($cid, $uid);
        return true;
    }

    $lesson = getLesson($lesson_id);

    if (empty($lesson)) {
        clearTemp($uid);
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'lesson_update_failed'));
        return true;
    }

    $video_file_id = isset($lesson['video_file_id']) ? $lesson['video_file_id'] : null;
    $video_file_unique_id = isset($lesson['video_file_unique_id']) ? $lesson['video_file_unique_id'] : null;

    if ($text === t($uid, 'skip')) {
        // eski video saqlanadi
    } elseif (isset($message->video)) {
        $video_file_id = isset($message->video->file_id) ? $message->video->file_id : null;
        $video_file_unique_id = isset($message->video->file_unique_id) ? $message->video->file_unique_id : null;
    } else {
        sendMessage($cid, t($uid, 'ask_edit_lesson_video_or_skip'));
        return true;
    }

    $updated = updateLesson(
        $lesson_id,
        isset($temp['edit_lesson_title_uz']) ? $temp['edit_lesson_title_uz'] : '',
        isset($temp['edit_lesson_content_uz']) ? $temp['edit_lesson_content_uz'] : '',
        $video_file_id,
        $video_file_unique_id
    );

    $course_id = isset($lesson['course_id']) ? $lesson['course_id'] : null;

    clearUserStep($uid);

    if ($updated) {
        sendMessage($cid, t($uid, 'lesson_updated_success'));
    } else {
        sendMessage($cid, t($uid, 'lesson_update_failed'));
    }

    if ($course_id) {
        sendAdminLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    clearTemp($uid);
    sendAdminMainMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_edit_lesson_content') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_edit_lesson_content'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_lesson_content_uz'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_lesson_video');

    $keyboard = [
        [['text' => t($uid, 'skip')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($cid, t($uid, 'ask_edit_lesson_video_or_skip'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
    return true;
}

    if ($step === 'admin_edit_lesson_title') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_edit_lesson_title'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_lesson_title_uz'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_lesson_content');
    sendMessage($cid, t($uid, 'ask_edit_lesson_content'));
    return true;
}

    if ($step === 'admin_select_lesson_for_edit') {
    $temp = getTemp($uid);
    $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

    if (!$course_id) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminLessonCoursesMenu($cid, $uid);
        return true;
    }

    $lessons = getLessonsByCourse($course_id);
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $buttonText = "📖 " . $lesson['order'] . ". " . $title;

        if ($text === $buttonText) {
            $temp['edit_lesson_id'] = $lesson['id'];
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_edit_lesson_title');
            sendMessage($cid, t($uid, 'ask_edit_lesson_title'));
            return true;
        }
    }

    sendAdminEditLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($step === 'admin_select_lesson_for_delete') {
    $temp = getTemp($uid);
    $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

    if (!$course_id) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminLessonCoursesMenu($cid, $uid);
        return true;
    }

    $lessons = getLessonsByCourse($course_id);
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $buttonText = "📖 " . $lesson['order'] . ". " . $title;

        if ($text === $buttonText) {
            if (deleteLesson($lesson['id'])) {
                sendMessage($cid, t($uid, 'lesson_deleted_success'));
            } else {
                sendMessage($cid, t($uid, 'lesson_delete_failed'));
            }

            clearUserStep($uid);
            sendAdminLessonsMenu($cid, $uid, $course_id);
            return true;
        }
    }

    sendAdminDeleteLessonsMenu($cid, $uid, $course_id);
    return true;
}
    
    if ($step === 'admin_add_lesson_title') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_lesson_title'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['lesson_title_uz'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_add_lesson_content');
        sendMessage($cid, t($uid, 'ask_lesson_content'));
        return true;
    }

    if ($step === 'admin_add_lesson_content') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_lesson_content'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['lesson_content_uz'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_add_lesson_video');

        $keyboard = [
            [['text' => t($uid, 'skip')]],
            [['text' => t($uid, 'admin_exit')]]
        ];

        sendMessage($cid, t($uid, 'ask_lesson_video_or_skip'), [
            'reply_markup' => json_encode([
                'keyboard' => $keyboard,
                'resize_keyboard' => true
            ])
        ]);
        return true;
    }

    if ($step === 'admin_add_lesson_video') {
        $temp = getTemp($uid);
        $course_id = isset($temp['lesson_course_id']) ? $temp['lesson_course_id'] : null;

        if (!$course_id) {
            clearTemp($uid);
            clearUserStep($uid);
            sendAdminLessonCoursesMenu($cid, $uid);
            return true;
        }

        $video_file_id = null;
        $video_file_unique_id = null;

        if ($text === t($uid, 'skip')) {
            $video_file_id = null;
            $video_file_unique_id = null;
        } elseif (isset($message->video)) {
            $video_file_id = isset($message->video->file_id) ? $message->video->file_id : null;
            $video_file_unique_id = isset($message->video->file_unique_id) ? $message->video->file_unique_id : null;
        } else {
            sendMessage($cid, t($uid, 'ask_lesson_video_or_skip'));
            return true;
        }

        $lesson = createLesson(
            $course_id,
            isset($temp['lesson_title_uz']) ? $temp['lesson_title_uz'] : '',
            isset($temp['lesson_content_uz']) ? $temp['lesson_content_uz'] : '',
            $video_file_id,
            $video_file_unique_id
        );

        clearUserStep($uid);

        $course = getCourse($course_id);
        $lang = getUserLang($uid);
        $courseName = getCourseNameByLang($course, $lang);
        $lessonTitle = getLessonTitleByLang($lesson, $lang);

        $msg = t($uid, 'lesson_added_success') . "\n\n";
        $msg .= "📚 <b>{$courseName}</b>\n";
        $msg .= "📖 <b>{$lessonTitle}</b>\n";
        $msg .= "🔢 " . t($uid, 'lesson_order_label') . ": " . (isset($lesson['order']) ? $lesson['order'] : '-');

        sendMessage($cid, $msg);
        sendAdminLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    // =======================
    // Testlar bo‘limi
    // =======================

    if ($text === t($uid, 'admin_tests')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminTestsMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'admin_add_test')) {
        clearTemp($uid);
        setUserStep($uid, 'admin_select_course_for_tests');
        sendAdminTestCoursesMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'admin_test_settings')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminTestSettingsView($cid, $uid);
        return true;
    }
    
    if ($text === t($uid, 'admin_delete_test')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_select_course_for_delete_test');
    sendAdminDeleteTestCoursesMenu($cid, $uid);
    return true;
}

    if ($text === t($uid, 'admin_edit_test')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_select_course_for_edit_test');
    sendAdminEditTestCoursesMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_edit_test_question') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_test_question'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_test_question'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_test_image');

    $keyboard = [
        [['text' => t($uid, 'skip')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($cid, t($uid, 'ask_test_image_or_skip'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
    return true;
}

if ($step === 'admin_edit_test_image') {
    $temp = getTemp($uid);

    if ($text === t($uid, 'skip')) {
        $temp['edit_test_image'] = null;
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_edit_test_a');
        sendMessage($cid, t($uid, 'ask_test_option_a'));
        return true;
    }

    if (isset($message->photo) && is_array($message->photo) && !empty($message->photo)) {
        $photo = end($message->photo);
        $file_id = isset($photo->file_id) ? $photo->file_id : null;

        $temp['edit_test_image'] = $file_id;
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_edit_test_a');
        sendMessage($cid, t($uid, 'ask_test_option_a'));
        return true;
    }

    sendMessage($cid, t($uid, 'ask_test_image_or_skip'));
    return true;
}

if ($step === 'admin_edit_test_a') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_test_option_a'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_a'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_test_b');
    sendMessage($cid, t($uid, 'ask_test_option_b'));
    return true;
}

if ($step === 'admin_edit_test_b') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_test_option_b'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_b'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_test_c');
    sendMessage($cid, t($uid, 'ask_test_option_c'));
    return true;
}

if ($step === 'admin_edit_test_c') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_test_option_c'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_c'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_test_d');
    sendMessage($cid, t($uid, 'ask_test_option_d'));
    return true;
}

if ($step === 'admin_edit_test_d') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_test_option_d'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_d'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_test_correct');
    sendMessage($cid, t($uid, 'ask_test_correct'));
    return true;
}

if ($step === 'admin_edit_test_correct') {
    $map = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3];
    $answer = strtoupper(trim((string)$text));

    if (!isset($map[$answer])) {
        sendMessage($cid, t($uid, 'choose_abcd'));
        return true;
    }

    $temp = getTemp($uid);

    if (
        empty($temp['edit_test_id']) ||
        !isset($temp['edit_test_question']) ||
        !isset($temp['edit_a']) ||
        !isset($temp['edit_b']) ||
        !isset($temp['edit_c']) ||
        !isset($temp['edit_d'])
    ) {
        clearTemp($uid);
        clearUserStep($uid);
        sendAdminMainMenu($cid, $uid);
        return true;
    }

    $updated = updateTestQuestion(
        $temp['edit_test_id'],
        $temp['edit_test_question'],
        [$temp['edit_a'], $temp['edit_b'], $temp['edit_c'], $temp['edit_d']],
        $map[$answer],
        isset($temp['edit_test_image']) ? $temp['edit_test_image'] : null
    );

    $lesson_id = isset($temp['edit_test_lesson_id']) ? $temp['edit_test_lesson_id'] : null;

    clearUserStep($uid);

    if ($updated) {
        sendMessage($cid, t($uid, 'test_updated_success'));
    } else {
        sendMessage($cid, t($uid, 'test_update_failed'));
    }

    if ($lesson_id) {
        setUserStep($uid, 'admin_select_test_for_edit');
        sendAdminEditTestsList($cid, $uid, $lesson_id);
        return true;
    }

    clearTemp($uid);
    sendAdminTestsMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_select_test_for_edit') {
    $temp = getTemp($uid);
    $lesson_id = isset($temp['edit_test_lesson_id']) ? $temp['edit_test_lesson_id'] : null;

    if (!$lesson_id) {
        clearTemp($uid);
        clearUserStep($uid);
        sendAdminTestsMenu($cid, $uid);
        return true;
    }

    $tests = getTestsByLesson($lesson_id);
    $lang = getUserLang($uid);

    foreach ($tests as $index => $test) {
        $question = getTestQuestionByLang($test, $lang);
        $short = function_exists('mb_substr') ? mb_substr($question, 0, 40) : substr($question, 0, 40);

        if ((function_exists('mb_strlen') ? mb_strlen($question) : strlen($question)) > 40) {
            $short .= '...';
        }

        $buttonText = "📝 " . ($index + 1) . ". " . $short;

        if ($text === $buttonText) {
            $temp['edit_test_id'] = $test['id'];
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_edit_test_question');
            sendMessage($cid, t($uid, 'ask_test_question'));
            return true;
        }
    }

    sendAdminEditTestsList($cid, $uid, $lesson_id);
    return true;
}

    if ($step === 'admin_select_lesson_for_edit_test') {
    $temp = getTemp($uid);
    $course_id = isset($temp['edit_test_course_id']) ? $temp['edit_test_course_id'] : null;

    if (!$course_id) {
        setUserStep($uid, 'admin_select_course_for_edit_test');
        sendAdminEditTestCoursesMenu($cid, $uid);
        return true;
    }

    $lessons = getLessonsByCourse($course_id);
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $buttonText = "📖 " . $lesson['order'] . ". " . $title;

        if ($text === $buttonText) {
            $temp['edit_test_lesson_id'] = $lesson['id'];
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_select_test_for_edit');
            sendAdminEditTestsList($cid, $uid, $lesson['id']);
            return true;
        }
    }

    sendAdminEditTestLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($step === 'admin_select_course_for_edit_test') {
    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminEditTestCoursesMenu($cid, $uid);
        return true;
    }

    $temp = getTemp($uid);
    $temp['edit_test_course_id'] = $course_id;
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_select_lesson_for_edit_test');
    sendAdminEditTestLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($step === 'admin_select_course_for_delete_test') {
    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminDeleteTestCoursesMenu($cid, $uid);
        return true;
    }

    $temp = getTemp($uid);
    $temp['delete_test_course_id'] = $course_id;
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_select_lesson_for_delete_test');
    sendAdminDeleteTestLessonsMenu($cid, $uid, $course_id);
    return true;
}

    if ($step === 'admin_select_lesson_for_delete_test') {
    $temp = getTemp($uid);
    $course_id = isset($temp['delete_test_course_id']) ? $temp['delete_test_course_id'] : null;

    if (!$course_id) {
        setUserStep($uid, 'admin_select_course_for_delete_test');
        sendAdminDeleteTestCoursesMenu($cid, $uid);
        return true;
    }

    $lessons = getLessonsByCourse($course_id);
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $buttonText = "📖 " . $lesson['order'] . ". " . $title;

        if ($text === $buttonText) {
            $temp['delete_test_lesson_id'] = $lesson['id'];
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_select_test_for_delete');
            sendAdminDeleteTestsList($cid, $uid, $lesson['id']);
            return true;
        }
    }

    sendAdminDeleteTestLessonsMenu($cid, $uid, $course_id);
    return true;
}
    
    if ($step === 'admin_select_test_for_delete') {
    $temp = getTemp($uid);
    $lesson_id = isset($temp['delete_test_lesson_id']) ? $temp['delete_test_lesson_id'] : null;

    if (!$lesson_id) {
        clearTemp($uid);
        clearUserStep($uid);
        sendAdminTestsMenu($cid, $uid);
        return true;
    }

    $tests = getTestsByLesson($lesson_id);
    $lang = getUserLang($uid);

    foreach ($tests as $index => $test) {
        $question = getTestQuestionByLang($test, $lang);
        $short = function_exists('mb_substr') ? mb_substr($question, 0, 40) : substr($question, 0, 40);

        if ((function_exists('mb_strlen') ? mb_strlen($question) : strlen($question)) > 40) {
            $short .= '...';
        }

        $buttonText = "📝 " . ($index + 1) . ". " . $short;

        if ($text === $buttonText) {
            if (deleteTest($test['id'])) {
                sendMessage($cid, t($uid, 'test_deleted_success'));
            } else {
                sendMessage($cid, t($uid, 'unknown_error'));
            }

            sendAdminDeleteTestsList($cid, $uid, $lesson_id);
            return true;
        }
    }

    sendAdminDeleteTestsList($cid, $uid, $lesson_id);
    return true;
}

    if ($step === 'admin_select_course_for_tests') {
        $course_id = findCourseIdByAdminButton($uid, $text);

        if (!$course_id) {
            sendAdminTestCoursesMenu($cid, $uid);
            return true;
        }

        $temp = getTemp($uid);
        $temp['test_course_id'] = $course_id;
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_select_lesson_for_tests');
        sendAdminTestLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    if ($step === 'admin_select_lesson_for_tests') {
        $temp = getTemp($uid);
        $course_id = isset($temp['test_course_id']) ? $temp['test_course_id'] : null;

        if (!$course_id) {
            setUserStep($uid, 'admin_select_course_for_tests');
            sendAdminTestCoursesMenu($cid, $uid);
            return true;
        }

        $lessons = getLessonsByCourse($course_id);
        $lang = getUserLang($uid);

        foreach ($lessons as $lesson) {
            $title = getLessonTitleByLang($lesson, $lang);
            $buttonText = "📖 " . $lesson['order'] . ". " . $title;

            if ($text === $buttonText) {
                $temp['test_lesson_id'] = $lesson['id'];
                saveTemp($uid, $temp);

                setUserStep($uid, 'admin_add_test_question');
                sendMessage($cid, t($uid, 'ask_test_question'));
                return true;
            }
        }

        sendAdminTestLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    if ($step === 'admin_add_test_question') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_test_question'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['test_question'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_add_test_image');

        $keyboard = [
            [['text' => t($uid, 'skip')]],
            [['text' => t($uid, 'admin_exit')]]
        ];

        sendMessage($cid, t($uid, 'ask_test_image_or_skip'), [
            'reply_markup' => json_encode([
                'keyboard' => $keyboard,
                'resize_keyboard' => true
            ])
        ]);
        return true;
    }

    if ($step === 'admin_add_test_image') {
        $temp = getTemp($uid);

        if ($text === t($uid, 'skip')) {
            $temp['test_image'] = null;
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_test_a');
            sendMessage($cid, t($uid, 'ask_test_option_a'));
            return true;
        }

        if (isset($message->photo) && is_array($message->photo) && !empty($message->photo)) {
            $photo = end($message->photo);
            $file_id = isset($photo->file_id) ? $photo->file_id : null;

            $temp['test_image'] = $file_id;
            saveTemp($uid, $temp);

            setUserStep($uid, 'admin_test_a');
            sendMessage($cid, t($uid, 'ask_test_option_a'));
            return true;
        }

        sendMessage($cid, t($uid, 'ask_test_image_or_skip'));
        return true;
    }

    if ($step === 'admin_test_a') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_test_option_a'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['a'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_test_b');
        sendMessage($cid, t($uid, 'ask_test_option_b'));
        return true;
    }

    if ($step === 'admin_test_b') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_test_option_b'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['b'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_test_c');
        sendMessage($cid, t($uid, 'ask_test_option_c'));
        return true;
    }

    if ($step === 'admin_test_c') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_test_option_c'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['c'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_test_d');
        sendMessage($cid, t($uid, 'ask_test_option_d'));
        return true;
    }

    if ($step === 'admin_test_d') {
        if (trim((string)$text) === '') {
            sendMessage($cid, t($uid, 'ask_test_option_d'));
            return true;
        }

        $temp = getTemp($uid);
        $temp['d'] = trim((string)$text);
        saveTemp($uid, $temp);

        setUserStep($uid, 'admin_test_correct');
        sendMessage($cid, t($uid, 'ask_test_correct'));
        return true;
    }

    if ($step === 'admin_test_correct') {
        $map = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3];
        $answer = strtoupper(trim((string)$text));

        if (!isset($map[$answer])) {
            sendMessage($cid, t($uid, 'choose_abcd'));
            return true;
        }

        $temp = getTemp($uid);

        if (
            empty($temp['test_course_id']) ||
            empty($temp['test_lesson_id']) ||
            !isset($temp['test_question']) ||
            !isset($temp['a']) ||
            !isset($temp['b']) ||
            !isset($temp['c']) ||
            !isset($temp['d'])
        ) {
            clearTemp($uid);
            clearUserStep($uid);
            sendAdminMainMenu($cid, $uid);
            return true;
        }

        createTestQuestion(
            $temp['test_course_id'],
            $temp['test_lesson_id'],
            $temp['test_question'],
            [$temp['a'], $temp['b'], $temp['c'], $temp['d']],
            $map[$answer],
            isset($temp['test_image']) ? $temp['test_image'] : null
        );

        $course_id = $temp['test_course_id'];

        clearTemp($uid);
        saveTemp($uid, ['test_course_id' => $course_id]);
        setUserStep($uid, 'admin_select_lesson_for_tests');

        sendMessage($cid, t($uid, 'test_added_success'));
        sendAdminTestLessonsMenu($cid, $uid, $course_id);
        return true;
    }

    // =======================
    // Test sozlamalari qiymatlari
    // =======================

    if ($step === 'set_test_questions') {
        if (!is_numeric($text) || (int)$text <= 0) {
            sendMessage($cid, t($uid, 'enter_number_error'));
            return true;
        }

        updateSetting('questions_per_test', (int)$text);
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'saved_success'));
        sendAdminTestSettingsView($cid, $uid);
        return true;
    }

    if ($step === 'set_test_percent') {
        if (!is_numeric($text) || (int)$text < 1 || (int)$text > 100) {
            sendMessage($cid, t($uid, 'enter_percent_error'));
            return true;
        }

        updateSetting('passing_percent', (int)$text);
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'saved_success'));
        sendAdminTestSettingsView($cid, $uid);
        return true;
    }

    if ($step === 'set_test_time') {
        if (!is_numeric($text) || (int)$text <= 0) {
            sendMessage($cid, t($uid, 'enter_time_error'));
            return true;
        }

        updateSetting('time_limit_minutes', (int)$text);
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'saved_success'));
        sendAdminTestSettingsView($cid, $uid);
        return true;
    }

    // =======================
    // To‘lovlar
    // =======================

    if ($text === t($uid, 'admin_payments')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminPaymentsMenu($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'admin_payments_pending')) {
        clearUserStep($uid);
        clearTemp($uid);
        sendAdminPendingPayments($cid, $uid);
        return true;
    }

    if ($text === t($uid, 'admin_payment_card_info')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminPaymentCardInfo($cid, $uid);
    return true;
}

if ($step === 'admin_edit_payment_card_number') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_payment_card_number'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['new_card_number'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_edit_payment_card_holder');
    sendMessage($cid, t($uid, 'ask_payment_card_holder'));
    return true;
}

if ($step === 'admin_edit_payment_card_holder') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'ask_payment_card_holder'));
        return true;
    }

    $temp = getTemp($uid);

    updateSetting('card_number', isset($temp['new_card_number']) ? (string)$temp['new_card_number'] : '');
    updateSetting('card_holder', trim((string)$text));
    notifyAdminsEvent(
    'card_info',
    'notification_card_info',
    'notification_action_card_info_updated',
    t($uid, 'payment_card_number') . ': ' . (isset($temp['new_card_number']) ? (string)$temp['new_card_number'] : '') .
    ' | ' .
    t($uid, 'payment_card_holder') . ': ' . trim((string)$text)
);
    
    
    clearUserStep($uid);
    clearTemp($uid);

    sendMessage($cid, t($uid, 'payment_card_saved'));
    sendAdminPaymentCardInfo($cid, $uid);
    return true;
}
    // =======================
    // Support reply
    // =======================

    if ($step === 'admin_support_reply') {
    $temp = getTemp($uid);
    $target_uid = isset($temp['support_target_user_id']) ? $temp['support_target_user_id'] : null;
    $support_id = isset($temp['support_id']) ? $temp['support_id'] : null;

    if (!$target_uid || !$support_id) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'support_target_not_found'));
        return true;
    }

    if (!canReplyToSupport($support_id, $uid)) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'support_reply_taken_by_other'));
        return true;
    }

    if (!isset($message->message_id)) {
        sendMessage($cid, t($uid, 'support_send_error'));
        return true;
    }

    sendMessage($target_uid, t($target_uid, 'support_reply_header'));

    $copied = bot('copyMessage', [
        'chat_id' => $target_uid,
        'from_chat_id' => $cid,
        'message_id' => $message->message_id
    ]);

    if (!isset($copied['ok']) || !$copied['ok']) {
        sendMessage($cid, t($uid, 'support_send_error'));
        return true;
    }

    closeSupportRequest($support_id);

    clearUserStep($uid);
    clearTemp($uid);

    sendMessage($cid, t($uid, 'support_reply_sent'));
    return true;
}
    //========
    //Adminlar
    //========
    
    if ($text === t($uid, 'admin_admins')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminAdminsMenu($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_add_admin')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_add_admin_id');
    sendMessage($cid, t($uid, 'ask_admin_id'));
    return true;
}

if ($text === t($uid, 'admin_remove_admin')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_remove_admin_id');
    sendMessage($cid, t($uid, 'ask_remove_admin_id'));
    return true;
}

if ($text === t($uid, 'admins_list')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminsList($cid, $uid);
    return true;
}

if ($step === 'admin_add_admin_id') {
    $new_admin_id = trim((string)$text);

    if ($new_admin_id === '' || !ctype_digit($new_admin_id)) {
        sendMessage($cid, t($uid, 'enter_numeric_id'));
        return true;
    }

    $result = addAdminId($new_admin_id);

    if ($result === 'exists') {
        sendMessage($cid, t($uid, 'admin_already_exists'));
    } elseif ($result === true) {
        sendMessage($cid, t($uid, 'admin_added_success'));
    } else {
        sendMessage($cid, t($uid, 'admin_add_failed'));
    }

    clearUserStep($uid);
    sendAdminAdminsMenu($cid, $uid);
    return true;
}

if ($step === 'admin_remove_admin_id') {
    $remove_admin_id = trim((string)$text);

    if ($remove_admin_id === '' || !ctype_digit($remove_admin_id)) {
        sendMessage($cid, t($uid, 'enter_numeric_id'));
        return true;
    }

    $result = removeAdminId($remove_admin_id);

    if ($result === 'protected') {
        sendMessage($cid, t($uid, 'main_admin_cannot_remove'));
    } elseif ($result === 'not_found') {
        sendMessage($cid, t($uid, 'admin_not_found_in_list'));
    } elseif ($result === true) {
        sendMessage($cid, t($uid, 'admin_removed_success'));
    } else {
        sendMessage($cid, t($uid, 'admin_remove_failed'));
    }

    clearUserStep($uid);
    sendAdminAdminsMenu($cid, $uid);
    return true;
}

    if ($step === 'admin_force_sub_add_link_title') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'force_sub_ask_link_title'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['force_sub_link_title'] = trim((string)$text);
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_force_sub_add_link_url');
    sendMessage($cid, t($uid, 'force_sub_ask_link_url'));
    return true;
}

if ($step === 'admin_force_sub_add_link_url') {
    if (trim((string)$text) === '') {
        sendMessage($cid, t($uid, 'force_sub_ask_link_url'));
        return true;
    }

    $temp = getTemp($uid);

    addForceSubLink(
        isset($temp['force_sub_link_title']) ? $temp['force_sub_link_title'] : 'Link',
        trim((string)$text)
    );

    clearUserStep($uid);
    clearTemp($uid);

    sendMessage($cid, t($uid, 'force_sub_link_added'));
    sendAdminForceSubView($cid, $uid);
    return true;
}
    
    // =======================
    // Placeholder bo‘limlar
    // =======================
    if ($text === t($uid, 'admin_notifications')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminNotificationsView($cid, $uid);
    return true;
}
    
    if ($text === t($uid, 'admin_users')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminUsersMenu($cid, $uid);
    return true;
}
    
    if ($text === t($uid, 'admin_block_user')) {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    if (blockUser($target_uid)) {
        sendMessage($cid, t($uid, 'user_blocked_admin'));
    } else {
        sendMessage($cid, t($uid, 'user_block_action_failed'));
    }

    $foundUser = getUser($target_uid);
    if (!empty($foundUser)) {
        sendAdminUserCard($cid, $uid, $foundUser);
        return true;
    }

    return true;
}

if ($text === t($uid, 'admin_unblock_user')) {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    if (unblockUser($target_uid)) {
        sendMessage($cid, t($uid, 'user_unblocked_admin'));
    } else {
        sendMessage($cid, t($uid, 'user_unblock_action_failed'));
    }

    $foundUser = getUser($target_uid);
    if (!empty($foundUser)) {
        sendAdminUserCard($cid, $uid, $foundUser);
        return true;
    }

    return true;
}
    
    if ($text === t($uid, 'admin_assign_course')) {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    setUserStep($uid, 'admin_select_course_to_assign_user');
    sendAdminAssignCourseMenu($cid, $uid);
    return true;
}
    
    if ($text === t($uid, 'admin_message_user')) {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    setUserStep($uid, 'admin_send_message_to_user');
    sendMessage($cid, t($uid, 'ask_admin_message_to_user'));
    return true;
}

if ($step === 'admin_send_message_to_user') {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    if (!isset($message->message_id)) {
        sendMessage($cid, t($uid, 'admin_message_send_failed'));
        return true;
    }

    // 1-xabar: sarlavha
    sendMessage($target_uid, t($target_uid, 'message_from_admin'));

    // 2-xabar: adminning asl xabari
    $copied = bot('copyMessage', [
        'chat_id' => $target_uid,
        'from_chat_id' => $cid,
        'message_id' => $message->message_id
    ]);

    if (!isset($copied['ok']) || !$copied['ok']) {
        sendMessage($cid, t($uid, 'admin_message_send_failed'));
        return true;
    }

    clearUserStep($uid);
    sendMessage($cid, t($uid, 'admin_message_sent'));

    $foundUser = getUser($target_uid);
    if (!empty($foundUser)) {
        sendAdminUserCard($cid, $uid, $foundUser);
        return true;
    }

    return true;
}

if ($text === t($uid, 'admin_users_list')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminUsersList($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_users_search')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_search_user_id');
    sendMessage($cid, t($uid, 'ask_user_id_search'));
    return true;
}

if ($step === 'admin_select_course_to_assign_user') {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminAssignCourseMenu($cid, $uid);
        return true;
    }

    if (assignCourseToUser($target_uid, $course_id)) {
        sendMessage($cid, t($uid, 'course_assigned_success'));

        $course = getCourse($course_id);
        $courseName = !empty($course) ? escapeHtml(getCourseNameByLang($course, getUserLang($target_uid))) : t($target_uid, 'unknown_value');

        sendMessage($target_uid, t($target_uid, 'course_assigned_user') . "\n\n📚 {$courseName}");
        sendMainMenu($target_uid, $target_uid);
    } else {
        sendMessage($cid, t($uid, 'course_assign_failed'));
    }

    clearUserStep($uid);

    $foundUser = getUser($target_uid);
    if (!empty($foundUser)) {
        sendAdminUserCard($cid, $uid, $foundUser);
        return true;
    }

    return true;
}

    if ($text === t($uid, 'admin_remove_course')) {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    $targetUser = getUser($target_uid);

    if (
        empty($targetUser) ||
        !isset($targetUser['purchased_courses']) ||
        !is_array($targetUser['purchased_courses']) ||
        empty($targetUser['purchased_courses'])
    ) {
        sendMessage($cid, t($uid, 'user_has_no_courses'));
        return true;
    }

    setUserStep($uid, 'admin_select_course_to_remove_from_user');
    sendAdminRemoveUserCoursesMenu($cid, $uid, $targetUser);
    return true;
}

    if ($step === 'admin_select_course_to_remove_from_user') {
    $temp = getTemp($uid);
    $target_uid = isset($temp['admin_view_user_id']) ? $temp['admin_view_user_id'] : null;

    if (!$target_uid) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    $targetUser = getUser($target_uid);

    if (
        empty($targetUser) ||
        !isset($targetUser['purchased_courses']) ||
        !is_array($targetUser['purchased_courses']) ||
        empty($targetUser['purchased_courses'])
    ) {
        clearUserStep($uid);
        sendMessage($cid, t($uid, 'user_has_no_courses'));
        return true;
    }

    $lang = getUserLang($uid);

    foreach ($targetUser['purchased_courses'] as $course_id) {
        $course = getCourse($course_id);

        if (empty($course)) {
            continue;
        }

        $buttonText = "📚 " . getCourseNameByLang($course, $lang);

        if ($text === $buttonText) {
            $courseNameForUser = escapeHtml(getCourseNameByLang($course, getUserLang($target_uid)));

            if (removeCourseFromUser($target_uid, $course_id)) {
                sendMessage($cid, t($uid, 'course_removed_success'));

                sendMessage($target_uid, t($target_uid, 'course_removed_user') . "\n\n📚 {$courseNameForUser}");
                sendMainMenu($target_uid, $target_uid);
            } else {
                sendMessage($cid, t($uid, 'course_remove_failed'));
            }

            clearUserStep($uid);

            $foundUser = getUser($target_uid);
            if (!empty($foundUser)) {
                sendAdminUserCard($cid, $uid, $foundUser);
                return true;
            }

            return true;
        }
    }

    sendAdminRemoveUserCoursesMenu($cid, $uid, $targetUser);
    return true;
}

if ($step === 'admin_search_user_id') {
    $search_uid = trim((string)$text);

    if ($search_uid === '') {
        sendMessage($cid, t($uid, 'ask_user_id_search'));
        return true;
    }

    $foundUser = getUser($search_uid);

    if (empty($foundUser)) {
        sendMessage($cid, t($uid, 'user_not_found'));
        return true;
    }

    $temp = getTemp($uid);
    $temp['admin_view_user_id'] = $search_uid;
    saveTemp($uid, $temp);

    clearUserStep($uid);
    sendAdminUserCard($cid, $uid, $foundUser);
    return true;
}

    if ($text === t($uid, 'admin_broadcast')) {
    clearUserStep($uid);
    clearTemp($uid);
    sendAdminBroadcastMenu($cid, $uid);
    return true;
}

if ($text === t($uid, 'admin_broadcast_all')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_broadcast_all_message');
    sendMessage($cid, t($uid, 'broadcast_prompt_all'));
    return true;
}

if ($text === t($uid, 'admin_broadcast_without_course')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_broadcast_without_course_message');
    sendMessage($cid, t($uid, 'broadcast_prompt_without_course'));
    return true;
}

if ($text === t($uid, 'admin_broadcast_with_course')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_broadcast_with_course_message');
    sendMessage($cid, t($uid, 'broadcast_prompt_with_course'));
    return true;
}

if ($text === t($uid, 'admin_broadcast_by_course')) {
    clearTemp($uid);
    setUserStep($uid, 'admin_select_course_for_broadcast');
    sendAdminBroadcastCoursesMenu($cid, $uid);
    return true;
}

if ($step === 'admin_select_course_for_broadcast') {
    $course_id = findCourseIdByAdminButton($uid, $text);

    if (!$course_id) {
        sendAdminBroadcastCoursesMenu($cid, $uid);
        return true;
    }

    $temp = getTemp($uid);
    $temp['broadcast_course_id'] = $course_id;
    saveTemp($uid, $temp);

    setUserStep($uid, 'admin_broadcast_by_course_message');
    sendMessage($cid, t($uid, 'broadcast_prompt_by_course'));
    return true;
}

if (
    $step === 'admin_broadcast_all_message' ||
    $step === 'admin_broadcast_with_course_message' ||
    $step === 'admin_broadcast_without_course_message' ||
    $step === 'admin_broadcast_by_course_message'
) {
    if (!isset($message->message_id)) {
        sendMessage($cid, t($uid, 'broadcast_send_error'));
        return true;
    }

    $targets = [];

    if ($step === 'admin_broadcast_all_message') {
        $targets = getAllUsers();
    } elseif ($step === 'admin_broadcast_with_course_message') {
        $targets = getUsersWithCourses();
    } elseif ($step === 'admin_broadcast_without_course_message') {
        $targets = getUsersWithoutCourses();
    } elseif ($step === 'admin_broadcast_by_course_message') {
        $temp = getTemp($uid);
        $course_id = isset($temp['broadcast_course_id']) ? $temp['broadcast_course_id'] : null;

        if (!$course_id) {
            clearUserStep($uid);
            clearTemp($uid);
            sendAdminBroadcastMenu($cid, $uid);
            return true;
        }

        $targets = getUsersByCourse($course_id);
    }

    if (empty($targets)) {
        clearUserStep($uid);
        clearTemp($uid);
        sendMessage($cid, t($uid, 'broadcast_no_users'));
        sendAdminBroadcastMenu($cid, $uid);
        return true;
    }

    $result = runBroadcastToUsers($uid, $cid, $message, $targets);

    clearUserStep($uid);
    clearTemp($uid);

    $summary = t($uid, 'broadcast_done') . "\n\n";
    $summary .= "📤 " . t($uid, 'broadcast_sent_label') . ": " . $result['sent'] . "\n";
    $summary .= "❌ " . t($uid, 'broadcast_failed_label') . ": " . $result['failed'];

    sendMessage($cid, $summary);
    sendAdminBroadcastMenu($cid, $uid);
    return true;
}

    if ($text === t($uid, 'admin_settings')) {
        sendMessage($cid, t($uid, 'admin_settings_coming_soon'));
        return true;
    }

    return false;
}

function sendAdminMainMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_courses')], ['text' => t($uid, 'admin_tests')]],
        [['text' => t($uid, 'admin_payments')], ['text' => t($uid, 'admin_lessons')]],
        [['text' => t($uid, 'admin_users')], ['text' => t($uid, 'admin_stats')]],
        [['text' => t($uid, 'admin_notifications')]],
        [['text' => t($uid, 'admin_broadcast')], ['text' => t($uid, 'admin_backups')]],
        [['text' => t($uid, 'admin_admins')], ['text' => t($uid, 'admin_force_sub')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_panel_title'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}


function sendAdminStats($chat_id, $uid)
{
    $users = function_exists('getAllUsers') ? getAllUsers() : [];
    $courses = function_exists('getAllCourses') ? getAllCourses() : [];
    $lessonsCount = function_exists('getLessonsCount') ? getLessonsCount() : 0;
    $tests = function_exists('getAllTests') ? getAllTests() : [];
    $payments = function_exists('getAllPayments') ? getAllPayments() : [];

    $usersTotal = count($users);
    $usersWithCourse = 0;
    $usersBlocked = 0;
    $usersCompletedAny = 0;
    $completedCoursesTotal = 0;

    foreach ($users as $user) {
        if (
            isset($user['purchased_courses']) &&
            is_array($user['purchased_courses']) &&
            !empty($user['purchased_courses'])
        ) {
            $usersWithCourse++;
        }

        if (!empty($user['blocked_until'])) {
            $usersBlocked++;
        }

        $completedCount = (
            isset($user['completed_courses']) &&
            is_array($user['completed_courses'])
        ) ? count($user['completed_courses']) : 0;

        if ($completedCount > 0) {
            $usersCompletedAny++;
            $completedCoursesTotal += $completedCount;
        }
    }

    $coursesTotal = count($courses);
    $testsTotal = count($tests);
    $paymentsTotal = count($payments);

    $paymentsPending = 0;
    $paymentsApproved = 0;
    $paymentsRejected = 0;

    foreach ($payments as $payment) {
        $status = isset($payment['status']) ? $payment['status'] : '';

        if ($status === PAYMENT_STATUS_PENDING) {
            $paymentsPending++;
        } elseif ($status === PAYMENT_STATUS_APPROVED) {
            $paymentsApproved++;
        } elseif ($status === PAYMENT_STATUS_REJECTED) {
            $paymentsRejected++;
        }
    }

    $text = t($uid, 'admin_stats') . "\n\n";

    $text .= t($uid, 'stats_section_users') . "\n";
    $text .= "• " . t($uid, 'stats_users_total') . ": <b>{$usersTotal}</b>\n";
    $text .= "• " . t($uid, 'stats_users_with_course') . ": <b>{$usersWithCourse}</b>\n";
    $text .= "• " . t($uid, 'stats_users_blocked') . ": <b>{$usersBlocked}</b>\n";
    $text .= "• " . t($uid, 'stats_users_completed_any') . ": <b>{$usersCompletedAny}</b>\n\n";

    $text .= t($uid, 'stats_section_content') . "\n";
    $text .= "• " . t($uid, 'stats_courses') . ": <b>{$coursesTotal}</b>\n";
    $text .= "• " . t($uid, 'stats_lessons_total') . ": <b>{$lessonsCount}</b>\n";
    $text .= "• " . t($uid, 'stats_tests_total') . ": <b>{$testsTotal}</b>\n";
    $text .= "• " . t($uid, 'stats_courses_completed_total') . ": <b>{$completedCoursesTotal}</b>\n\n";

    $text .= t($uid, 'stats_section_payments') . "\n";
    $text .= "• " . t($uid, 'stats_payments_total') . ": <b>{$paymentsTotal}</b>\n";
    $text .= "• " . t($uid, 'stats_payments_pending') . ": <b>{$paymentsPending}</b>\n";
    $text .= "• " . t($uid, 'stats_payments_approved') . ": <b>{$paymentsApproved}</b>\n";
    $text .= "• " . t($uid, 'stats_payments_rejected') . ": <b>{$paymentsRejected}</b>";

    sendMessage($chat_id, $text);
}

function sendAdminCoursesMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_add_course')]],
        [['text' => t($uid, 'admin_edit_course')]],
        [['text' => t($uid, 'admin_delete_course')]],
        [['text' => t($uid, 'admin_courses_list')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_courses'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminCoursesList($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $text = t($uid, 'admin_courses_list') . "\n\n";

    foreach ($courses as $index => $course) {
        $name = escapeHtml(getCourseNameByLang($course, $lang));
        $text .= ($index + 1) . ". <b>{$name}</b>\n";
        $text .= "💳 " . escapeHtml(isset($course['price']) ? $course['price'] : '-') . "\n";
        $text .= "📡 " . escapeHtml(isset($course['channel_title']) ? $course['channel_title'] : '-') . "\n\n";
    }

    sendMessage($chat_id, $text);
}

function sendAdminLessonCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    setUserStep($uid, 'admin_select_course_for_lessons');

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_lessons'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function findCourseIdByAdminButton($uid, $text)
{
    $courses = getAllCourses();
    $lang = getUserLang($uid);

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        if ($text === "📚 " . $name) {
            return $course['id'];
        }
    }

    return null;
}

function sendAdminLessonsMenu($chat_id, $uid, $course_id)
{
    $course = getCourse($course_id);

    if (empty($course)) {
        sendAdminLessonCoursesMenu($chat_id, $uid);
        return;
    }

    $lang = getUserLang($uid);
    $courseName = escapeHtml(getCourseNameByLang($course, $lang));

    $keyboard = [
        [['text' => t($uid, 'admin_add_lesson')]],
        [['text' => t($uid, 'admin_edit_lesson')]],
        [['text' => t($uid, 'admin_delete_lesson')]],
        [['text' => t($uid, 'admin_lessons_list')]],
        [['text' => t($uid, 'admin_lessons')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'lesson_menu_title') . "\n\n<b>{$courseName}</b>", [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminLessonsList($chat_id, $uid, $course_id)
{
    $course = getCourse($course_id);

    if (empty($course)) {
        sendAdminLessonCoursesMenu($chat_id, $uid);
        return;
    }

    $lessons = getLessonsByCourse($course_id);
    $lang = getUserLang($uid);
    $courseName = escapeHtml(getCourseNameByLang($course, $lang));

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        sendAdminLessonsMenu($chat_id, $uid, $course_id);
        return;
    }

    $text = "📖 <b>{$courseName}</b>\n\n";

    foreach ($lessons as $lesson) {
        $title = escapeHtml(getLessonTitleByLang($lesson, $lang));
        $text .= $lesson['order'] . ". <b>{$title}</b>\n";
    }

    sendMessage($chat_id, $text);
}

function sendAdminTestsMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_add_test')]],
        [['text' => t($uid, 'admin_edit_test')]],
        [['text' => t($uid, 'admin_delete_test')]],
        [['text' => t($uid, 'admin_test_settings')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_tests'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminTestCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_tests'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminTestLessonsMenu($chat_id, $uid, $course_id)
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $keyboard[] = [['text' => "📖 " . $lesson['order'] . ". " . $title]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_lesson_for_tests'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminTestSettingsView($chat_id, $uid)
{
    $settings = getSettings();

    $questions = isset($settings['questions_per_test']) ? (int)$settings['questions_per_test'] : 10;
    $percent = isset($settings['passing_percent']) ? (int)$settings['passing_percent'] : 70;
    $time = isset($settings['time_limit_minutes']) ? (int)$settings['time_limit_minutes'] : 15;
    $shuffleQuestions = isset($settings['shuffle_questions']) ? (bool)$settings['shuffle_questions'] : true;
    $shuffleOptions = isset($settings['shuffle_options']) ? (bool)$settings['shuffle_options'] : true;
    $showDetails = isset($settings['show_detailed_results']) ? (bool)$settings['show_detailed_results'] : true;

    $yes = function_exists('t') ? t($uid, 'yes_word') : 'Ha';
    $no = function_exists('t') ? t($uid, 'no_word') : "Yo'q";

    $text = t($uid, 'test_settings_title') . "\n\n";
    $text .= "🔢 " . t($uid, 'test_settings_questions') . ": <b>{$questions}</b>\n";
    $text .= "📊 " . t($uid, 'test_settings_percent') . ": <b>{$percent}%</b>\n";
    $text .= "⏱ " . t($uid, 'test_settings_time') . ": <b>{$time}</b>\n";
    $text .= "🔀 " . t($uid, 'test_settings_shuffle_questions') . ": <b>" . ($shuffleQuestions ? $yes : $no) . "</b>\n";
    $text .= "🔀 " . t($uid, 'test_settings_shuffle_options') . ": <b>" . ($shuffleOptions ? $yes : $no) . "</b>\n";
    $text .= "📋 " . t($uid, 'test_settings_details') . ": <b>" . ($showDetails ? $yes : $no) . "</b>";

    $inline = [
        [
            ['text' => t($uid, 'test_settings_questions'), 'callback_data' => 'test_settings_questions']
        ],
        [
            ['text' => t($uid, 'test_settings_percent'), 'callback_data' => 'test_settings_percent']
        ],
        [
            ['text' => t($uid, 'test_settings_time'), 'callback_data' => 'test_settings_time']
        ],
        [
            ['text' => t($uid, 'test_settings_shuffle_questions'), 'callback_data' => 'test_settings_shuffle_questions']
        ],
        [
            ['text' => t($uid, 'test_settings_shuffle_options'), 'callback_data' => 'test_settings_shuffle_options']
        ],
        [
            ['text' => t($uid, 'test_settings_details'), 'callback_data' => 'test_settings_details']
        ]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}

function sendAdminPaymentsMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_payments_pending')]],
        [['text' => t($uid, 'admin_payment_card_info')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_payments'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminPendingPayments($chat_id, $uid)
{
    if (!function_exists('getPaymentsByStatus')) {
        sendMessage($chat_id, t($uid, 'payments_system_not_ready'));
        return;
    }

    $payments = getPaymentsByStatus(PAYMENT_STATUS_PENDING);

    if (empty($payments)) {
        sendMessage($chat_id, t($uid, 'no_pending_payments'));
        return;
    }

    $keyboard = [];

    foreach ($payments as $payment) {
        $paymentId = isset($payment['id']) ? (string)$payment['id'] : '';
        if ($paymentId === '') {
            continue;
        }

        $userName = isset($payment['user_name']) && $payment['user_name'] !== ''
            ? (string)$payment['user_name']
            : '-';

        $courseName = getUserLang($uid) === 'uz_cyrl'
            ? ((isset($payment['course_name_uz_cyrl']) && $payment['course_name_uz_cyrl'] !== '') ? (string)$payment['course_name_uz_cyrl'] : '-')
            : ((isset($payment['course_name_uz']) && $payment['course_name_uz'] !== '') ? (string)$payment['course_name_uz'] : '-');

        $price = isset($payment['price']) && $payment['price'] !== ''
            ? (string)$payment['price']
            : '-';

        $keyboard[] = [[
            'text' => '💳 ' . $userName . ' | ' . $courseName . ' | ' . $price,
            'callback_data' => 'payment_view_' . $paymentId
        ]];
    }

    if (empty($keyboard)) {
        sendMessage($chat_id, t($uid, 'no_pending_payments'));
        return;
    }

    sendMessage($chat_id, t($uid, 'pending_payments_title'), [
        'reply_markup' => json_encode([
            'inline_keyboard' => $keyboard
        ])
    ]);
}
function sendAdminDeleteTestCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_delete_test'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminDeleteTestLessonsMenu($chat_id, $uid, $course_id)
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $keyboard[] = [['text' => "📖 " . $lesson['order'] . ". " . $title]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_lesson_for_delete_test'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminDeleteTestsList($chat_id, $uid, $lesson_id)
{
    $tests = getTestsByLesson($lesson_id);

    if (empty($tests)) {
        sendMessage($chat_id, t($uid, 'no_tests_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($tests as $index => $test) {
        $question = getTestQuestionByLang($test, $lang);
        $short = function_exists('mb_substr') ? mb_substr($question, 0, 40) : substr($question, 0, 40);

        if ((function_exists('mb_strlen') ? mb_strlen($question) : strlen($question)) > 40) {
            $short .= '...';
        }

        $keyboard[] = [['text' => "📝 " . ($index + 1) . ". " . $short]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_test_for_delete'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminDeleteLessonsMenu($chat_id, $uid, $course_id)
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $keyboard[] = [['text' => "📖 " . $lesson['order'] . ". " . $title]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_lesson_for_delete'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminDeleteCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_delete'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminEditTestCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_edit_test'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminEditTestLessonsMenu($chat_id, $uid, $course_id)
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $keyboard[] = [['text' => "📖 " . $lesson['order'] . ". " . $title]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_lesson_for_edit_test'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminEditTestsList($chat_id, $uid, $lesson_id)
{
    $tests = getTestsByLesson($lesson_id);

    if (empty($tests)) {
        sendMessage($chat_id, t($uid, 'no_tests_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($tests as $index => $test) {
        $question = getTestQuestionByLang($test, $lang);
        $short = function_exists('mb_substr') ? mb_substr($question, 0, 40) : substr($question, 0, 40);

        if ((function_exists('mb_strlen') ? mb_strlen($question) : strlen($question)) > 40) {
            $short .= '...';
        }

        $keyboard[] = [['text' => "📝 " . ($index + 1) . ". " . $short]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_test_for_edit'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminEditLessonsMenu($chat_id, $uid, $course_id)
{
    $lessons = getLessonsByCourse($course_id);

    if (empty($lessons)) {
        sendMessage($chat_id, t($uid, 'no_lessons_yet'));
        return;
    }

    $keyboard = [];
    $lang = getUserLang($uid);

    foreach ($lessons as $lesson) {
        $title = getLessonTitleByLang($lesson, $lang);
        $keyboard[] = [['text' => "📖 " . $lesson['order'] . ". " . $title]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_lesson_for_edit'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminEditCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_edit'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminUsersMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_users_list')]],
        [['text' => t($uid, 'admin_users_search')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_users_menu_title'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminUsersList($chat_id, $uid)
{
    $users = getAllUsers();

    if (empty($users)) {
        sendMessage($chat_id, t($uid, 'user_not_found'));
        return;
    }

    $text = t($uid, 'users_list_title') . "\n\n";
    $limit = 20;
    $count = 0;

    foreach ($users as $user) {
        if ($count >= $limit) {
            break;
        }

        $userId = isset($user['id']) ? $user['id'] : t($uid, 'unknown_value');
        $name = isset($user['name']) && $user['name'] !== '' ? escapeHtml($user['name']) : t($uid, 'unknown_value');
        $username = !empty($user['username']) ? '@' . escapeHtml($user['username']) : '';
        $text .= ($count + 1) . ". {$name} {$username}\n";
        $text .= "🆔 " . escapeHtml($userId) . "\n\n";

        $count++;
    }

    if (count($users) > $limit) {
        $text .= "...\n";
    }

    $keyboard = [
        [['text' => t($uid, 'admin_users_search')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminUserCard($chat_id, $uid, $user)
{
    $userId = isset($user['id']) ? escapeHtml($user['id']) : t($uid, 'unknown_value');
    $name = isset($user['name']) && $user['name'] !== '' ? escapeHtml($user['name']) : t($uid, 'unknown_value');
    $username = !empty($user['username']) ? '@' . escapeHtml($user['username']) : t($uid, 'unknown_value');
    $lang = isset($user['lang']) && $user['lang'] ? escapeHtml($user['lang']) : t($uid, 'unknown_value');
    $createdAt = isset($user['created_at']) && $user['created_at'] ? escapeHtml($user['created_at']) : t($uid, 'unknown_value');

    $currentCourseName = t($uid, 'unknown_value');
    if (!empty($user['current_course_id'])) {
        $course = getCourse($user['current_course_id']);
        if (!empty($course)) {
            $currentCourseName = escapeHtml(getCourseNameByLang($course, getUserLang($uid)));
        }
    }

    $purchasedCount = isset($user['purchased_courses']) && is_array($user['purchased_courses']) ? count($user['purchased_courses']) : 0;
    $completedLessons = isset($user['completed_lessons']) && is_array($user['completed_lessons']) ? count($user['completed_lessons']) : 0;
    $passedTests = isset($user['passed_tests']) && is_array($user['passed_tests']) ? count($user['passed_tests']) : 0;

    $isBlocked = !empty($user['blocked_until']);
    $statusText = $isBlocked ? t($uid, 'user_status_blocked') : t($uid, 'user_status_active');

    $text = t($uid, 'user_card_title') . "\n\n";
    $text .= "🆔 <code>{$userId}</code>\n";
    $text .= "👤 {$name}\n";
    $text .= "🔗 {$username}\n";
    $text .= "🌐 " . t($uid, 'user_lang_label') . ": {$lang}\n";
    $text .= "📌 " . t($uid, 'user_status_label') . ": {$statusText}\n";
    $text .= "🎯 " . t($uid, 'user_current_course_label') . ": {$currentCourseName}\n";
    $text .= "📚 " . t($uid, 'user_purchased_courses_label') . ": {$purchasedCount}\n";
    $text .= "📖 " . t($uid, 'user_completed_lessons_label') . ": {$completedLessons}\n";
    $text .= "📝 " . t($uid, 'user_passed_tests_label') . ": {$passedTests}\n";
    $text .= "⏰ " . t($uid, 'user_registered_at_label') . ": {$createdAt}";

    $keyboard = [
        [['text' => t($uid, 'admin_message_user')]],
        [
            ['text' => t($uid, 'admin_assign_course')],
            ['text' => t($uid, 'admin_remove_course')]
        ],
        [
            ['text' => t($uid, 'admin_block_user')],
            ['text' => t($uid, 'admin_unblock_user')]
        ],
        [['text' => t($uid, 'admin_users_search')]],
        [['text' => t($uid, 'admin_users_list')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminAssignCourseMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_to_assign'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminRemoveUserCoursesMenu($chat_id, $uid, $targetUser)
{
    if (
        !isset($targetUser['purchased_courses']) ||
        !is_array($targetUser['purchased_courses']) ||
        empty($targetUser['purchased_courses'])
    ) {
        sendMessage($chat_id, t($uid, 'user_has_no_courses'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($targetUser['purchased_courses'] as $course_id) {
        $course = getCourse($course_id);

        if (empty($course)) {
            continue;
        }

        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_to_remove'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}
function sendAdminBroadcastMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_broadcast_all')]],
        [['text' => t($uid, 'admin_broadcast_with_course')]],
        [['text' => t($uid, 'admin_broadcast_without_course')]],
        [['text' => t($uid, 'admin_broadcast_by_course')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_broadcast_menu_title'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminBroadcastCoursesMenu($chat_id, $uid)
{
    $courses = getAllCourses();

    if (empty($courses)) {
        sendMessage($chat_id, t($uid, 'no_courses_yet'));
        return;
    }

    $lang = getUserLang($uid);
    $keyboard = [];

    foreach ($courses as $course) {
        $name = getCourseNameByLang($course, $lang);
        $keyboard[] = [['text' => "📚 " . $name]];
    }

    $keyboard[] = [['text' => t($uid, 'back')]];
    $keyboard[] = [['text' => t($uid, 'admin_exit')]];

    sendMessage($chat_id, t($uid, 'select_course_for_broadcast'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function runBroadcastToUsers($uid, $chat_id, $message, $targets)
{
    $sent = 0;
    $failed = 0;

    foreach ($targets as $targetUser) {
        $target_uid = isset($targetUser['id']) ? $targetUser['id'] : null;

        if (!$target_uid) {
            continue;
        }

        if ((string)$target_uid === (string)$uid) {
            continue;
        }

        if (function_exists('isUserBlocked') && isUserBlocked($target_uid)) {
            continue;
        }

        sendMessage($target_uid, t($target_uid, 'broadcast_header'));

        $copied = bot('copyMessage', [
            'chat_id' => $target_uid,
            'from_chat_id' => $chat_id,
            'message_id' => $message->message_id
        ]);

        if (isset($copied['ok']) && $copied['ok']) {
            $sent++;
        } else {
            $failed++;
        }
    }

    return [
        'sent' => $sent,
        'failed' => $failed
    ];
}
function sendAdminAdminsMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_add_admin')]],
        [['text' => t($uid, 'admin_remove_admin')]],
        [['text' => t($uid, 'admins_list')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admins_menu_title'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function sendAdminsList($chat_id, $uid)
{
    $admins = getAdmins();

    if (empty($admins)) {
        sendMessage($chat_id, t($uid, 'admin_not_found_in_list'));
        return;
    }

    $text = t($uid, 'admins_list_title') . "\n\n";

    foreach ($admins as $index => $admin_id) {
        $adminUser = getUser($admin_id);
        $name = !empty($adminUser['name']) ? escapeHtml($adminUser['name']) : t($uid, 'unknown_value');
        $username = !empty($adminUser['username']) ? '@' . escapeHtml($adminUser['username']) : '';

        $text .= ($index + 1) . ". {$name} {$username}\n";
        $text .= "🆔 <code>" . escapeHtml($admin_id) . "</code>";

        if ((string)$admin_id === (string)MAIN_ADMIN_ID) {
            $text .= " ⭐";
        }

        $text .= "\n\n";
    }

    sendMessage($chat_id, $text);
}
function getBackupBaseUrl(): string
{
    $host = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
    if ($host === '') {
        return '';
    }

    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';

    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? (string)$_SERVER['SCRIPT_NAME'] : '/index.php';
    $basePath = str_replace('\\', '/', dirname($scriptName));
    $basePath = $basePath === '/' ? '' : rtrim($basePath, '/');

    return $scheme . '://' . $host . $basePath;
}

function formatBackupBytes($bytes): string
{
    $bytes = (int)$bytes;

    if ($bytes >= 1024 * 1024 * 1024) {
        return round($bytes / 1024 / 1024 / 1024, 2) . ' GB';
    }

    if ($bytes >= 1024 * 1024) {
        return round($bytes / 1024 / 1024, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' B';
}

function getBackupFilesList(): array
{
    $dir = BASE_PATH . '/storage/backups';

    if (!is_dir($dir)) {
        return [];
    }

    $files = glob($dir . '/db_backup_*.sql*');
    if (!is_array($files)) {
        return [];
    }

    usort($files, static function ($a, $b) {
        return filemtime($b) <=> filemtime($a);
    });

    return $files;
}

function sendAdminBackupMenu($chat_id, $uid)
{
    $keyboard = [
        [['text' => t($uid, 'admin_backup_run_now')]],
        [['text' => t($uid, 'admin_backup_send_latest')]],
        [['text' => t($uid, 'admin_backup_logs')], ['text' => t($uid, 'admin_backup_files')]],
        [['text' => t($uid, 'back')]],
        [['text' => t($uid, 'admin_exit')]]
    ];

    sendMessage($chat_id, t($uid, 'admin_backup_menu_title'), [
        'reply_markup' => json_encode([
            'keyboard' => $keyboard,
            'resize_keyboard' => true
        ])
    ]);
}

function runAdminBackupNow($chat_id, $uid): void
{
    if (BACKUP_SECRET_KEY === '') {
        sendMessage($chat_id, t($uid, 'admin_backup_not_configured'));
        return;
    }

    $baseUrl = getBackupBaseUrl();
    if ($baseUrl === '') {
        sendMessage(
            $chat_id,
            t($uid, 'admin_backup_failed') . "\n" . t($uid, 'admin_backup_base_url_not_found')
        );
        return;
    }

    $url = $baseUrl . '/cron/backup_db.php';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Backup-Secret: ' . BACKUP_SECRET_KEY]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        sendMessage($chat_id, t($uid, 'admin_backup_failed') . "\n<code>" . htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>');
        return;
    }

    $response = trim((string)$response);

    if (preg_match('/OK:\s*([^\r\n]+)/', $response, $matches)) {
        $okLine = 'OK: ' . trim((string)$matches[1]);
        sendMessage($chat_id, t($uid, 'admin_backup_success') . "\n<code>" . htmlspecialchars($okLine, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>');
        return;
    }

    sendMessage($chat_id, t($uid, 'admin_backup_failed') . "\n<code>" . htmlspecialchars($response, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>');
}

function sendAdminBackupLogs($chat_id, $uid): void
{
    try {
        $rows = dbFetchAllRows(
            "SELECT filename, file_size, status, message, created_at
             FROM backup_logs
             ORDER BY id DESC
             LIMIT 10"
        );
    } catch (Throwable $e) {
        $rows = [];
    }

    if (empty($rows)) {
        sendMessage($chat_id, t($uid, 'admin_backup_no_logs'));
        return;
    }

    $text = t($uid, 'admin_backup_logs_title') . "\n\n";

    foreach ($rows as $row) {
        $status = isset($row['status']) ? strtoupper((string)$row['status']) : '-';
        $filename = isset($row['filename']) && $row['filename'] !== null ? (string)$row['filename'] : '-';
        $fileSize = isset($row['file_size']) && $row['file_size'] !== null ? formatBackupBytes($row['file_size']) : '-';
        $createdAt = isset($row['created_at']) ? (string)$row['created_at'] : '-';
        $message = isset($row['message']) && $row['message'] !== null ? (string)$row['message'] : '-';

        $text .= "• <b>{$status}</b>\n";
        $text .= t($uid, 'admin_backup_label_file') . ": <code>" . htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>\n";
        $text .= t($uid, 'admin_backup_label_size') . ": " . htmlspecialchars($fileSize, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n";
        $text .= t($uid, 'admin_backup_label_time') . ": <code>" . htmlspecialchars($createdAt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>\n";
        $text .= t($uid, 'admin_backup_label_note') . ": " . htmlspecialchars(mb_substr($message, 0, 120), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n\n";
    }

    sendMessage($chat_id, $text);
}

function sendAdminBackupFiles($chat_id, $uid): void
{
    $files = getBackupFilesList();

    if (empty($files)) {
        sendMessage($chat_id, t($uid, 'admin_backup_no_files'));
        return;
    }

    $text = t($uid, 'admin_backup_files_title') . "\n\n";
    $count = 0;

    foreach ($files as $file) {
        $count++;
        if ($count > 10) {
            break;
        }

        $name = basename($file);
        $size = formatBackupBytes(filesize($file) ?: 0);
        $time = date('Y-m-d H:i:s', filemtime($file) ?: time());

        $text .= $count . ". <code>" . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>\n";
        $text .= "   " . t($uid, 'admin_backup_label_size') . ": " . htmlspecialchars($size, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n";
        $text .= "   " . t($uid, 'admin_backup_label_date') . ": <code>" . htmlspecialchars($time, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>\n\n";
    }

    sendMessage($chat_id, $text);
}
function buildAdminBackupCaption(string $uid, string $filePath): string
{
    $fileName = basename($filePath);
    $fileSize = is_file($filePath) ? (int)(filesize($filePath) ?: 0) : 0;
    $fileTime = is_file($filePath) ? (int)(filemtime($filePath) ?: time()) : time();

    $safeFileName = htmlspecialchars($fileName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeSize = htmlspecialchars(formatBackupBytes($fileSize), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeDate = htmlspecialchars(date('Y-m-d H:i:s', $fileTime), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $lines = [
        t($uid, 'admin_backup_caption_title'),
        t($uid, 'admin_backup_label_file') . ': <code>' . $safeFileName . '</code>',
        t($uid, 'admin_backup_label_size') . ': ' . $safeSize,
        t($uid, 'admin_backup_label_date') . ': <code>' . $safeDate . '</code>',
    ];

    return implode("\n", $lines);
}

function sendLatestBackupToAdminChat($chat_id, $uid): void
{
    $files = getBackupFilesList();

    if (empty($files)) {
        sendMessage($chat_id, t($uid, 'admin_backup_latest_not_found'));
        return;
    }

    $latestFile = $files[0];
    $caption = buildAdminBackupCaption((string)$uid, $latestFile);

    $response = sendDocumentFile($chat_id, $latestFile, $caption);

    if (!is_array($response) || !($response['ok'] ?? false)) {
        sendMessage($chat_id, t($uid, 'admin_backup_send_failed'));
    }
}
function getAdminPaymentCourseName($payment, $uid): string
{
    if (getUserLang($uid) === 'uz_cyrl') {
        return isset($payment['course_name_uz_cyrl']) && $payment['course_name_uz_cyrl'] !== ''
            ? (string)$payment['course_name_uz_cyrl']
            : '-';
    }

    return isset($payment['course_name_uz']) && $payment['course_name_uz'] !== ''
        ? (string)$payment['course_name_uz']
        : '-';
}

function sendAdminPaymentDetail($chat_id, $uid, $payment_id)
{
    $payment = getPayment($payment_id);

    if (empty($payment)) {
        sendMessage($chat_id, t($uid, 'payment_not_found'));
        return;
    }

    $userName = isset($payment['user_name']) && $payment['user_name'] !== '' ? $payment['user_name'] : '-';
    $userId = isset($payment['user_id']) && $payment['user_id'] !== '' ? $payment['user_id'] : '-';
    $courseName = getAdminPaymentCourseName($payment, $uid);
    $price = isset($payment['price']) && $payment['price'] !== '' ? $payment['price'] : '-';
    $status = isset($payment['status']) && $payment['status'] !== '' ? $payment['status'] : '-';
    $createdAt = isset($payment['created_at']) && $payment['created_at'] !== '' ? $payment['created_at'] : '-';
    $checkFileId = isset($payment['check_file_id']) ? (string)$payment['check_file_id'] : '';

    $caption =
        "👤 " . htmlspecialchars($userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n" .
        "🆔 <code>" . htmlspecialchars((string)$userId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>\n" .
        "📚 " . htmlspecialchars($courseName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n" .
        "💰 " . htmlspecialchars((string)$price, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n" .
        "📌 " . htmlspecialchars((string)$status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n" .
        "🕒 <code>" . htmlspecialchars((string)$createdAt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>";

    $keyboard = [
        [
            [
                'text' => ' ' . t($uid, 'approve_button'),
                'callback_data' => 'approve_payment_' . $payment_id
            ],
            [
                'text' => ' ' . t($uid, 'reject_button'),
                'callback_data' => 'reject_payment_' . $payment_id
            ]
        ],
        [
            [
                'text' => ' ' . t($uid, 'back'),
                'callback_data' => 'payment_back_to_list'
            ]
        ]
    ];

    if ($checkFileId !== '') {
        sendPhoto($chat_id, $checkFileId, $caption, [
            'reply_markup' => json_encode([
                'inline_keyboard' => $keyboard
            ])
        ]);
        return;
    }

    sendMessage($chat_id, $caption, [
        'reply_markup' => json_encode([
            'inline_keyboard' => $keyboard
        ])
    ]);
}
function sendAdminPaymentCardInfo($chat_id, $uid)
{
    $cardNumber = (string)getSettingValue('card_number', DEFAULT_SETTINGS['card_number']);
    $cardHolder = (string)getSettingValue('card_holder', DEFAULT_SETTINGS['card_holder']);

    $text = t($uid, 'payment_card_info_title') . "\n\n";
    $text .= "💳 " . t($uid, 'payment_card_number') . ": <code>{$cardNumber}</code>\n";
    $text .= "👤 " . t($uid, 'payment_card_holder') . ": <b>{$cardHolder}</b>";

    sendMessage($chat_id, $text, [
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [
                    [
                        'text' => t($uid, 'payment_card_edit_button'),
                        'callback_data' => 'payment_card_edit'
                    ]
                ]
            ]
        ])
    ]);
}
function sendAdminForceSubView($chat_id, $uid, $message_id = null)
{
    $config = getForceSubConfig();
    $channels = refreshForceSubChannels();
    $links = getForceSubLinks();

    $text = t($uid, 'force_sub_title') . "\n\n";
    $text .= t($uid, 'force_sub_status_label') . ': ';
    $text .= !empty($config['enabled']) ? t($uid, 'force_sub_status_on') : t($uid, 'force_sub_status_off');
    $text .= "\n\n";

    $text .= t($uid, 'force_sub_channels_label') . ":\n";

    if (empty($channels)) {
        $text .= t($uid, 'force_sub_no_channels');
    } else {
        foreach ($channels as $index => $channel) {
            $title = !empty($channel['title'])
                ? $channel['title']
                : t($uid, 'force_sub_channel_line') . ' ' . ($index + 1);

            $state = !empty($channel['is_valid']) ? '✅' : '⚠️';

            $channelLink = '';
            if (!empty($channel['invite_link'])) {
                $channelLink = $channel['invite_link'];
            } elseif (!empty($channel['username'])) {
                $channelLink = 'https://t.me/' . ltrim((string)$channel['username'], '@');
            }

            $text .= ($index + 1) . '. ' . $state . ' ' . $title;

            if (empty($channel['is_valid'])) {
                $text .= ' — ' . t($uid, 'force_sub_invalid_channel');
            }

            if ($channelLink !== '') {
                $text .= "\n🔗 <code>{$channelLink}</code>";
            }

            $text .= "\n";
        }
    }

    $text .= "\n";
    $text .= t($uid, 'force_sub_links_label') . ":\n";

    if (empty($links)) {
        $text .= t($uid, 'force_sub_no_links');
    } else {
        foreach ($links as $index => $link) {
            $title = !empty($link['title']) ? $link['title'] : ('Link ' . ($index + 1));
            $url = !empty($link['url']) ? $link['url'] : '';

            $text .= ($index + 1) . '. ' . $title;

            if ($url !== '') {
                $text .= "\n🔗 <code>{$url}</code>";
            }

            $text .= "\n";
        }
    }

    $replyMarkup = json_encode([
        'inline_keyboard' => [
            [
                ['text' => t($uid, 'force_sub_add_channel'), 'callback_data' => 'force_sub_add_channel'],
                ['text' => t($uid, 'force_sub_remove_channel'), 'callback_data' => 'force_sub_remove_menu']
            ],
            [
                ['text' => t($uid, 'force_sub_add_link'), 'callback_data' => 'force_sub_add_link'],
                ['text' => t($uid, 'force_sub_remove_link'), 'callback_data' => 'force_sub_remove_link_menu']
            ],
            [
                ['text' => t($uid, 'force_sub_toggle'), 'callback_data' => 'force_sub_toggle']
            ]
        ]
    ]);

    if ($message_id) {
        bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => $replyMarkup
        ]);
        return true;
    }

    sendMessage($chat_id, $text, [
        'reply_markup' => $replyMarkup
    ]);

    return true;
}

function sendForceSubRemoveMenu($chat_id, $uid)
{
    $channels = refreshForceSubChannels();

    if (empty($channels)) {
        sendMessage($chat_id, t($uid, 'force_sub_no_channels'));
        return;
    }

    $inline = [];

    foreach ($channels as $channel) {
        $title = !empty($channel['title']) ? $channel['title'] : t($uid, 'force_sub_channel_line');
        $inline[] = [[
            'text' => '❌ ' . $title,
            'callback_data' => 'force_sub_remove_' . $channel['id']
        ]];
    }

    sendMessage($chat_id, t($uid, 'force_sub_select_remove'), [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}
function sendForceSubRemoveLinkMenu($chat_id, $uid)
{
    $links = getForceSubLinks();

    if (empty($links)) {
        sendMessage($chat_id, t($uid, 'force_sub_no_links'));
        return;
    }

    $inline = [];

    foreach ($links as $link) {
        $title = !empty($link['title']) ? $link['title'] : 'Link';

        $inline[] = [[
            'text' => '❌ ' . $title,
            'callback_data' => 'force_sub_remove_link_' . $link['id']
        ]];
    }

    sendMessage($chat_id, t($uid, 'force_sub_select_remove_link'), [
        'reply_markup' => json_encode([
            'inline_keyboard' => $inline
        ])
    ]);
}
function sendAdminNotificationsView($chat_id, $uid, $message_id = null)
{
    $notifications = getNotificationSettings();

    $map = [
        'new_user' => t($uid, 'notification_new_user'),
        'card_info' => t($uid, 'notification_card_info'),
        'force_sub' => t($uid, 'notification_force_sub'),
        'courses' => t($uid, 'notification_courses'),
        'lessons' => t($uid, 'notification_lessons'),
        'tests' => t($uid, 'notification_tests'),
        'admins' => t($uid, 'notification_admins'),
        'settings' => t($uid, 'notification_settings'),
        'broadcast' => t($uid, 'notification_broadcast'),
    ];

    $text = t($uid, 'notifications_title') . "\n\n";

    foreach ($map as $key => $label) {
        $status = !empty($notifications[$key])
            ? t($uid, 'notification_enabled_word')
            : t($uid, 'notification_disabled_word');

        $text .= $label . ": {$status}\n";
    }

    $inline = [
        [
            ['text' => t($uid, 'notification_new_user'), 'callback_data' => 'toggle_notification_new_user']
        ],
        [
            ['text' => t($uid, 'notification_card_info'), 'callback_data' => 'toggle_notification_card_info']
        ],
        [
            ['text' => t($uid, 'notification_force_sub'), 'callback_data' => 'toggle_notification_force_sub']
        ],
        [
            ['text' => t($uid, 'notification_courses'), 'callback_data' => 'toggle_notification_courses']
        ],
        [
            ['text' => t($uid, 'notification_lessons'), 'callback_data' => 'toggle_notification_lessons']
        ],
        [
            ['text' => t($uid, 'notification_tests'), 'callback_data' => 'toggle_notification_tests']
        ],
        [
            ['text' => t($uid, 'notification_admins'), 'callback_data' => 'toggle_notification_admins']
        ],
        [
            ['text' => t($uid, 'notification_settings'), 'callback_data' => 'toggle_notification_settings']
        ],
        [
            ['text' => t($uid, 'notification_broadcast'), 'callback_data' => 'toggle_notification_broadcast']
        ]
    ];

    $replyMarkup = json_encode([
        'inline_keyboard' => $inline
    ]);

    if ($message_id) {
        bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => $replyMarkup
        ]);
        return true;
    }

    sendMessage($chat_id, $text, [
        'reply_markup' => $replyMarkup
    ]);

    return true;
}