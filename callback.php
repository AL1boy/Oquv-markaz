<?php

function handleCallbackQuery()
{
    global $callback, $uid, $cid;

    if (!$callback) {
        return false;
    }

    $data = isset($callback->data) ? (string)$callback->data : '';
    $chat_id = isset($callback->message->chat->id) ? $callback->message->chat->id : $cid;
    $callback_id = isset($callback->id) ? $callback->id : null;
    $admin_id = isset($callback->from->id) ? $callback->from->id : null;

    // Bloklangan oddiy userlar callback ishlata olmaydi
    if ($uid && !isAdmin($uid) && function_exists('isUserBlocked') && isUserBlocked($uid)) {
        sendMessage($chat_id, t($uid, 'user_blocked'));
        return true;
    }

    // Majburiy obuna tekshiruvi
    if (
        $uid &&
        !isAdmin($uid) &&
        $data !== 'force_sub_check' &&
        function_exists('shouldForceSubForUser') &&
        shouldForceSubForUser($uid) &&
        function_exists('isUserFullySubscribedToForceSub') &&
        !isUserFullySubscribedToForceSub($uid)
    ) {
        sendForceSubPage($chat_id, $uid);
        return true;
    }

    if ($callback_id) {
        answerCallback($callback_id);
    }

    // =========================
    // 📢 FORCE SUB
    // =========================
    if ($data === 'force_sub_add_link') {
    if (!isAdmin($admin_id)) {
        return true;
    }

    clearTemp($uid);
    setUserStep($uid, 'admin_force_sub_add_link_title');
    sendMessage($chat_id, t($uid, 'force_sub_ask_link_title'));
    return true;
}

if ($data === 'force_sub_remove_link_menu') {
    if (!isAdmin($admin_id)) {
        return true;
    }

    sendForceSubRemoveLinkMenu($chat_id, $uid);
    return true;
}

if (strpos($data, 'force_sub_remove_link_') === 0) {
    if (!isAdmin($admin_id)) {
        return true;
    }

    $id = str_replace('force_sub_remove_link_', '', $data);
    removeForceSubLink($id);

    sendMessage($chat_id, t($uid, 'force_sub_link_removed'));
    return true;
}
    if ($data === 'force_sub_check') {
        if (isUserFullySubscribedToForceSub($uid)) {
            sendMessage($chat_id, t($uid, 'force_sub_complete'));
            sendMainMenu($chat_id, $uid);
        } else {
            sendMessage($chat_id, t($uid, 'force_sub_not_complete'));
            sendForceSubPage($chat_id, $uid);
        }

        return true;
    }

    if ($data === 'force_sub_add_channel') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        clearTemp($uid);
        setUserStep($uid, 'admin_force_sub_add_channel');
        sendMessage($chat_id, t($uid, 'force_sub_ask_forward'));
        return true;
    }

    if ($data === 'force_sub_remove_menu') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        sendForceSubRemoveMenu($chat_id, $uid);
        return true;
    }

    if ($data === 'force_sub_toggle') {
    if (!isAdmin($admin_id)) {
        return true;
    }

    $message_id = isset($callback->message->message_id) ? $callback->message->message_id : null;

    setForceSubEnabled(!isForceSubEnabled());
    sendAdminForceSubView($chat_id, $uid, $message_id);
    return true;
}


    if (strpos($data, 'force_sub_remove_') === 0) {
    if (!isAdmin($admin_id)) {
        return true;
    }

    $message_id = isset($callback->message->message_id) ? $callback->message->message_id : null;
    $id = str_replace('force_sub_remove_', '', $data);

    removeForceSubChannel($id);

    if ($message_id) {
        sendAdminForceSubView($chat_id, $uid, $message_id);
    } else {
        sendMessage($chat_id, t($uid, 'force_sub_channel_removed'));
        sendAdminForceSubView($chat_id, $uid);
    }

    return true;
}

    if (strpos($data, 'toggle_notification_') === 0) {
    if (!isAdmin($admin_id)) {
        return true;
    }

    $key = str_replace('toggle_notification_', '', $data);
    $message_id = isset($callback->message->message_id) ? $callback->message->message_id : null;

    toggleNotification($key);

    if ($message_id) {
        sendAdminNotificationsView($chat_id, $uid, $message_id);
    } else {
        sendAdminNotificationsView($chat_id, $uid);
    }

    return true;
}

    // =========================
    // 💬 SUPPORT
    // =========================

    if (strpos($data, 'support_reply_') === 0) {
        if (!isAdmin($admin_id)) {
            return true;
        }

        $support_id = str_replace('support_reply_', '', $data);

        if (
            !function_exists('getSupportRequest') ||
            !function_exists('lockSupportForReply')
        ) {
            return true;
        }

        $request = getSupportRequest($support_id);

        if (empty($request)) {
            return true;
        }

        $lock = lockSupportForReply($support_id, $admin_id);

        if ($lock === 'closed') {
            sendMessage($chat_id, t($admin_id, 'support_already_closed'));
            return true;
        }

        if ($lock === 'taken_by_other') {
            sendMessage($chat_id, t($admin_id, 'support_reply_taken_by_other'));
            return true;
        }

        if ($lock !== 'ok') {
            return true;
        }

        $temp = getTemp($admin_id);
        $temp['support_target_user_id'] = $request['user_id'];
        $temp['support_id'] = $support_id;
        saveTemp($admin_id, $temp);

        setUserStep($admin_id, 'admin_support_reply');
        sendMessage(
            $chat_id,
            t($admin_id, 'support_reply_taken_by_you') . "\n\n" . t($admin_id, 'support_reply_prompt')
        );
        return true;
    }

    // =========================
    // 📚 USER COURSES INLINE FLOW
    // =========================

    if ($data === 'user_courses_back') {
        sendUserCoursesList($chat_id, $uid);
        return true;
    }

    if (strpos($data, 'course_view_') === 0) {
        $course_id = str_replace('course_view_', '', $data);
        $course = getCourse($course_id);

        if (!empty($course)) {
            sendSingleCourseView($chat_id, $uid, $course);
        }

        return true;
    }

    if (strpos($data, 'buy_course_') === 0) {
        $course_id = str_replace('buy_course_', '', $data);
        $course = getCourse($course_id);

        if (!empty($course)) {
            sendCoursePaymentInfo($chat_id, $uid, $course);
        }

        return true;
    }

    // =========================
    // 🧠 TEST ANSWERS
    // =========================

    if (strpos($data, 'test_answer_') === 0) {
        // Yangi format: test_answer_{savol}_{variant}; eski format: test_answer_{variant}
        $questionIndex = null;

        if (preg_match('/^test_answer_(\d+)_(\d+)$/', $data, $m)) {
            $questionIndex = (int)$m[1];
            $index = (int)$m[2];
        } else {
            $index = (int)str_replace('test_answer_', '', $data);
        }

        if (function_exists('isTestSessionExpired') && isTestSessionExpired($uid)) {
            finishTest($chat_id, $uid, true);
            return true;
        }

        if (processTestAnswer($uid, $index, $questionIndex)) {
            sendNextQuestion($chat_id, $uid);
        } elseif ($questionIndex === null) {
            sendMessage($chat_id, t($uid, 'test_answer_process_error'));
        }
        // Eskirgan tugma (savol raqami mos emas) bosilsa jim e'tiborsiz qoldiramiz

        return true;
    }

    // =========================
    // ⚙️ TEST SETTINGS
    // =========================

    if ($data === 'test_settings_questions') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        setUserStep($uid, 'set_test_questions');
        sendMessage($chat_id, t($uid, 'ask_test_questions_count'));
        return true;
    }

    if ($data === 'test_settings_percent') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        setUserStep($uid, 'set_test_percent');
        sendMessage($chat_id, t($uid, 'ask_test_percent'));
        return true;
    }

    if ($data === 'test_settings_time') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        setUserStep($uid, 'set_test_time');
        sendMessage($chat_id, t($uid, 'ask_test_time'));
        return true;
    }

    if ($data === 'test_settings_shuffle_questions') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        toggleSetting('shuffle_questions');
        sendAdminTestSettingsView($chat_id, $uid);
        return true;
    }

    if ($data === 'test_settings_shuffle_options') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        toggleSetting('shuffle_options');
        sendAdminTestSettingsView($chat_id, $uid);
        return true;
    }

    if ($data === 'test_settings_details') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        toggleSetting('show_detailed_results');
        sendAdminTestSettingsView($chat_id, $uid);
        return true;
    }

    // =========================
    // 🏦 PAYMENT CARD EDIT
    // =========================

    if ($data === 'payment_card_edit') {
        if (!isAdmin($admin_id)) {
            return true;
        }

        clearTemp($uid);
        setUserStep($uid, 'admin_edit_payment_card_number');
        sendMessage($chat_id, t($uid, 'ask_payment_card_number'));
        return true;
    }

    // =========================
    // 💰 PAYMENT APPROVE
    // =========================

    if (strpos($data, 'approve_payment_') === 0) {
        if (!isAdmin($admin_id)) {
            return true;
        }

        $payment_id = str_replace('approve_payment_', '', $data);
        $payment = getPayment($payment_id);

        if (empty($payment)) {
            sendMessage($chat_id, t($uid, 'payment_not_found'));
            return true;
        }

        if (!approvePaymentAndActivateCourse($payment_id, $admin_id)) {
            sendMessage($chat_id, t($uid, 'payment_approve_failed'));
            return true;
        }

        $payment = getPayment($payment_id);
        $user_id = isset($payment['user_id']) ? $payment['user_id'] : null;
        $course_id = isset($payment['course_id']) ? $payment['course_id'] : null;

        if ($user_id && $course_id) {
            $course = getCourse($course_id);
            $courseName = !empty($course) ? getCourseNameByLang($course, getUserLang($user_id)) : '-';
            $inviteLink = !empty($course) && isset($course['invite_link']) ? $course['invite_link'] : '';

            sendMessage($user_id, t($user_id, 'payment_approved_user') . "\n\n📚 {$courseName}");

            if (!empty($inviteLink)) {
                sendMessage($user_id, t($user_id, 'join_channel_text'), [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                [
                                    'text' => t($user_id, 'join_channel_button'),
                                    'url' => $inviteLink
                                ]
                            ]
                        ]
                    ])
                ]);
            }

            sendMainMenu($user_id, $user_id);
        }

        sendMessage($chat_id, t($uid, 'payment_approved_admin'));
        return true;
    }

    // =========================
    // ❌ PAYMENT REJECT
    // =========================

    if (strpos($data, 'reject_payment_') === 0) {
        if (!isAdmin($admin_id)) {
            return true;
        }

        $payment_id = str_replace('reject_payment_', '', $data);
        $payment = getPayment($payment_id);

        if (empty($payment)) {
            sendMessage($chat_id, t($uid, 'payment_not_found'));
            return true;
        }

        if (!rejectPayment($payment_id, $admin_id)) {
            sendMessage($chat_id, t($uid, 'payment_reject_failed'));
            return true;
        }

        $user_id = isset($payment['user_id']) ? $payment['user_id'] : null;

        if ($user_id) {
            sendMessage($user_id, t($user_id, 'payment_rejected_user'));
            sendMainMenu($user_id, $user_id);
        }

        sendMessage($chat_id, t($uid, 'payment_rejected_admin'));
        return true;
    }

    return false;
}