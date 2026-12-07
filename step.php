<?php

declare(strict_types=1);

function getStepFile($uid): string
{
    return STEPS_PATH . '/' . $uid . '.txt';
}

function getUserStep($uid): string
{
    $user = getUser($uid);

    if (empty($user)) {
        return 'none';
    }

    return !empty($user['step']) ? (string)$user['step'] : 'none';
}

function setUserStep($uid, $step): bool
{
    $user = getUser($uid);

    if (empty($user)) {
        $user = ensureUserExists($uid);
    }

    $user['step'] = (string)$step;

    return saveUser($uid, $user);
}

function clearUserStep($uid): bool
{
    return setUserStep($uid, 'none');
}
