<?php

Broadcast::channel('exploration-output-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
