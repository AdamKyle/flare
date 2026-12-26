<?php

namespace App\Flare\Models;

use Database\Factories\RaidFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Raid extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'story',
        'raid_boss_id',
        'raid_monster_ids',
        'raid_boss_location_id',
        'corrupted_location_ids',
        'item_specialty_reward_type',
        'artifact_item_id',
        'raid_type',
        'scheduled_event_description',
    ];

    protected $casts = [
        'raid_monster_ids' => 'array',
        'corrupted_location_ids' => 'array',
        'item_specialty_reward_type' => 'string',
    ];

    /**
     * Return the raid's boss and listed critters from the raid Monster cache for the Game Map, the boss only when one of the Locations is the boss Location.
     *
     * @param GameMap $gameMap
     * @param array $locationIds
     * @return array
     */
    public function getMonstersForSelection(GameMap $gameMap, array $locationIds): array
    {
        $raidMonsters = Cache::get('raid-monsters');

        if (empty($raidMonsters) || ! isset($raidMonsters[$gameMap->name])) {
            return [];
        }

        return collect($raidMonsters[$gameMap->name]['data'])
            ->filter(fn (array $monster): bool => $this->isSelectableMonster($monster, $locationIds))
            ->map(fn (array $monster): array => $this->labelRaidBoss($monster))
            ->values()
            ->all();
    }

    /**
     * Get the raid boss Monster.
     *
     * @return HasOne
     */
    public function raidBoss(): HasOne
    {
        return $this->hasOne(Monster::class, 'id', 'raid_boss_id');
    }

    /**
     * Get the Location the raid boss lives at.
     *
     * @return HasOne
     */
    public function raidBossLocation(): HasOne
    {
        return $this->hasOne(Location::class, 'id', 'raid_boss_location_id');
    }

    /**
     * Get the artifact Item the raid rewards.
     *
     * @return HasOne
     */
    public function artifactItem(): HasOne
    {
        return $this->hasOne(Item::class, 'id', 'artifact_item_id');
    }

    /**
     * Determine whether the cached Monster belongs to this raid's selection for the given Locations.
     *
     * @param array $monster
     * @param array $locationIds
     * @return bool
     */
    private function isSelectableMonster(array $monster, array $locationIds): bool
    {
        if (! $monster['is_raid_boss']) {
            return in_array($monster['id'], $this->raid_monster_ids);
        }

        if (! in_array($this->raid_boss_location_id, $locationIds)) {
            return false;
        }

        return $this->raid_boss_id === $monster['id'];
    }

    /**
     * Add the raid boss suffix to the Monster's name when it is the raid boss.
     *
     * @param array $monster
     * @return array
     */
    private function labelRaidBoss(array $monster): array
    {
        if (! $monster['is_raid_boss']) {
            return $monster;
        }

        $monster['name'] = $monster['name'].' (RAID BOSS)';

        return $monster;
    }

    /**
     * Create the model factory for raids; protected because the framework's HasFactory declares it.
     *
     * @return RaidFactory
     */
    protected static function newFactory(): RaidFactory
    {
        return RaidFactory::new();
    }
}
