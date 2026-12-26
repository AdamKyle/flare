<?php

// Updating Quests
Broadcast::channel('update-quests', function ($user) {
    return ['id' => $user->id];
});

// Updating Raid Quests
Broadcast::channel('update-raid-quests', function ($user) {
    return ['id' => $user->id];
});
