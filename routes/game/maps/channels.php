<?php

// When the timeout for movement should show
Broadcast::channel('show-timeout-move-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

// When the server moves the character and the map must refetch.
Broadcast::channel('refresh-character-map-{userId}', function ($user, int $userId) {
    return $user->id === $userId;
});

// When we update the monsters list based on location.
Broadcast::channel('update-monsters-list-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

// When we update the raid monsters list based on location.
Broadcast::channel('update-raid-monsters-list-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

// When a kingdom is settled.
BroadCast::channel('global-map-update', function ($user) {
    return ['id' => $user->id];
});

// When the NPC Kingdoms update.
Broadcast::channel('npc-kingdoms-update', function ($user) {
    return ['id' => $user->id];
});

// When a enemy kingdoms morale gets updated.
broadCast::channel('enemy-kingdom-morale-update', function ($user) {
    return ['id' => $user->id];
});

// When we need to update crafting options based on location
broadCast::channel('update-location-base-crafting-options-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

// When we need to update event goals
broadCast::channel('update-location-base-event-goals-{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});

// When a shared Gem World profile's global progression updates for every observing player.
Broadcast::channel('gem-profile-progression-{profileType}-{profileId}', function ($user) {
    return ['id' => $user->id];
});
