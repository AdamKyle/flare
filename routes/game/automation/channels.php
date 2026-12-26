<?php

// when the exploration log updates.
Broadcast::channel('automation-log-update-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
