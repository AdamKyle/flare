<?php

Broadcast::channel('exploration-output-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

Broadcast::channel('exploration-warning-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
