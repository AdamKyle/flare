<?php

// When a characters boons update.
Broadcast::channel('update-boons-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
