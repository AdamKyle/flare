<?php

// When the guide quest completed toast should be shown or hidden
Broadcast::channel('guide-quest-completed-toast-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
