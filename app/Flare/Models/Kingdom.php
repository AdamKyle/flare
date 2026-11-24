<?php

namespace App\Flare\Models;

use App\Game\Kingdoms\Values\KingdomMaxValue;
use App\Game\PassiveSkills\Values\PassiveSkillTypeValue;
use App\Game\Skills\Values\SkillTypeValue;
use Database\Factories\KingdomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kingdom extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'character_id',
        'game_map_id',
        'name',
        'color',
        'max_stone',
        'max_wood',
        'max_clay',
        'max_iron',
        'max_steel',
        'current_stone',
        'current_wood',
        'current_clay',
        'current_iron',
        'current_steel',
        'current_population',
        'max_population',
        'x_position',
        'y_position',
        'current_morale',
        'max_morale',
        'treasury',
        'gold_bars',
        'published',
        'npc_owned',
        'last_walked',
        'protected_until',
        'is_capital',
        'updated_at',
        'auto_walked',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'color' => 'array',
        'max_stone' => 'integer',
        'max_wood' => 'integer',
        'max_clay' => 'integer',
        'max_iron' => 'integer',
        'max_steel' => 'integer',
        'current_steel' => 'integer',
        'current_stone' => 'integer',
        'current_wood' => 'integer',
        'current_clay' => 'integer',
        'current_iron' => 'integer',
        'current_population' => 'integer',
        'max_population' => 'integer',
        'x_position' => 'integer',
        'y_position' => 'integer',
        'current_morale' => 'float',
        'max_morale' => 'float',
        'treasury' => 'integer',
        'gold_bars' => 'integer',
        'published' => 'boolean',
        'npc_owned' => 'boolean',
        'is_capital' => 'boolean',
        'auto_walked' => 'boolean',
        'last_walked' => 'datetime',
        'protected_until' => 'datetime',
    ];

    /**
     * Set the kingdom's last walked time to now.
     *
     * @return void
     */
    public function updateLastWalked()
    {
        $this->update([
            'last_walked' => now(),
        ]);
    }

    /**
     * Return the owner's kingdom defence passive bonus.
     *
     * @return float
     */
    public function fetchDefenceBonusFromPassive(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::KINGDOM_DEFENCE);
    }

    /**
     * Return the owner's kingdom resource gain passive bonus.
     *
     * @return float
     */
    public function fetchResourceBonus(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::KINGDOM_RESOURCE_GAIN);
    }

    /**
     * Return the owner's unit cost reduction passive bonus.
     *
     * @return float
     */
    public function fetchUnitCostReduction(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::KINGDOM_UNIT_COST_REDUCTION);
    }

    /**
     * Return the owner's building cost reduction passive bonus.
     *
     * @return float
     */
    public function fetchBuildingCostReduction(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::KINGDOM_BUILDING_COST_REDUCTION);
    }

    /**
     * Return the owner's iron cost reduction passive bonus.
     *
     * @return float
     */
    public function fetchIronCostReduction(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::IRON_COST_REDUCTION);
    }

    /**
     * Return the owner's steel smelting time reduction passive bonus.
     *
     * @return float
     */
    public function fetchSmeltingTimeReduction(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::STEEL_SMELTING_TIME_REDUCTION);
    }

    /**
     * Return the owner's population cost reduction passive bonus.
     *
     * @return float
     */
    public function fetchPopulationCostReduction(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::POPULATION_COST_REDUCTION);
    }

    /**
     * Return the owner's airship attack increase passive bonus.
     *
     * @return float
     */
    public function fetchAirShipAttackIncrease(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::AIRSHIP_ATTACK_INCREASE);
    }

    /**
     * Return the owner's airship unit defence passive bonus.
     *
     * @return float
     */
    public function fetchAirShipDefenceIncrease(): float
    {
        return $this->getPercentageForPassive(PassiveSkillTypeValue::AIRSHIP_UNIT_DEFENCE);
    }

    /**
     * Return the given attribute from the owner's Skill that affects kingdoms.
     *
     * @param string $attribute
     * @return float
     */
    public function fetchKingBasedSkillValue(string $attribute): float
    {
        return $this->character->skills->filter(function ($skill) {
            return $skill->skill_type === SkillTypeValue::EFFECTS_KINGDOM->value;
        })->first()->{$attribute};
    }

    /**
     * Return the kingdom's total defence bonus from walls, treasury, gold bars and passives.
     *
     * @return float
     */
    public function fetchKingdomDefenceBonus(): float
    {
        $passiveBonus = $this->fetchDefenceBonusFromPassive();
        $treasury = $this->fetchTreasuryDefenceBonus();
        $walls = $this->getWallsDefence();
        $goldBars = $this->fetchGoldBarsDefenceBonus();

        return $walls + $treasury + $goldBars + $passiveBonus;
    }

    /**
     * Return the defence bonus from the kingdom's treasury relative to the max treasury.
     *
     * @return float
     */
    public function fetchTreasuryDefenceBonus(): float
    {
        return $this->treasury / KingdomMaxValue::MAX_TREASURY;
    }

    /**
     * Return the defence bonus from the kingdom's gold bars relative to the max gold bars.
     *
     * @return float
     */
    public function fetchGoldBarsDefenceBonus(): float
    {
        return $this->gold_bars / KingdomMaxValue::MAX_GOLD_BARS;
    }

    /**
     * Return the kingdom item resistance bonus from the owner's pledged faction NPCs, capped at 95%.
     *
     * @return float
     */
    public function kingdomItemResistanceBonus(): float
    {
        if (is_null($this->character)) {
            return 0;
        }

        $loyalty = $this->character->factionLoyalties()->where('is_pledged', true)->first();

        if (is_null($loyalty)) {
            return 0;
        }

        $factionNpcs = $loyalty->factionLoyaltyNpcs;

        $totalDefence = $factionNpcs->sum('current_kingdom_item_defence_bonus');

        return min($totalDefence, .95);
    }

    /**
     * Return the defence the kingdom's walls give from their level, reduced by lost durability.
     *
     * @return float
     */
    public function getWallsDefence(): float
    {
        $walls = $this->buildings->filter(function ($building) {
            return $building->gameBuilding->is_walls;
        })->first();

        if (is_null($walls)) {
            return 0.0;
        }

        if ($walls->current_durability <= 0) {
            return 0.0;
        }

        if ($walls->current_durability < $walls->max_durability) {
            $wallDefenceReduction = 1.0 - ($walls->current_durability / $walls->max_durability);
            $baseDefence = ($walls->level / $walls->gameBuilding->max_level) * 100;
            $totalDefence = ($baseDefence - $baseDefence * $wallDefenceReduction) / 100;

            if ($totalDefence < 0) {
                return 0;
            }

            return $totalDefence;
        }

        return $walls->level / $walls->gameBuilding->max_level;
    }

    /**
     * Return the game map the kingdom is on.
     *
     * @return BelongsTo
     */
    public function gameMap()
    {
        return $this->belongsTo(GameMap::class, 'game_map_id', 'id');
    }

    /**
     * Return the kingdom's buildings.
     *
     * @return HasMany
     */
    public function buildings()
    {
        return $this->hasMany(KingdomBuilding::class, 'kingdom_id', 'id');
    }

    /**
     * Return the kingdom's queued building upgrades and repairs.
     *
     * @return HasMany
     */
    public function buildingsQueue()
    {
        return $this->hasMany(BuildingInQueue::class, 'kingdom_id', 'id');
    }

    /**
     * Return the kingdom's capital city building queue.
     *
     * @return HasMany
     */
    public function capitalCityBuildingQueue()
    {
        return $this->hasMany(CapitalCityBuildingQueue::class, 'kingdom_id', 'id');
    }

    /**
     * Return the kingdom's capital city unit queue.
     *
     * @return HasMany
     */
    public function unitsQueue()
    {
        return $this->hasMany(CapitalCityUnitQueue::class, 'kingdom_id', 'id');
    }

    /**
     * Return the units being recruited in the kingdom.
     *
     * @return HasMany
     */
    public function unitRecruitmentQueue(): HasMany
    {
        return $this->hasMany(UnitInQueue::class, 'kingdom_id', 'id');
    }

    /**
     * Return the unit movements leaving the kingdom.
     *
     * @return HasMany
     */
    public function unitsMovementQueue()
    {
        return $this->hasMany(UnitMovementQueue::class, 'from_kingdom_id', 'id');
    }

    /**
     * Return the unit movements heading to the kingdom.
     *
     * @return HasMany
     */
    public function incomingUnitsMovementQueue(): HasMany
    {
        return $this->hasMany(UnitMovementQueue::class, 'to_kingdom_id', 'id');
    }

    /**
     * Return the Character who owns the kingdom.
     *
     * @return BelongsTo
     */
    public function character()
    {
        return $this->belongsTo(Character::class, 'character_id', 'id');
    }

    /**
     * Return the kingdom's units.
     *
     * @return HasMany
     */
    public function units()
    {
        return $this->hasMany(KingdomUnit::class, 'kingdom_id', 'id');
    }

    /**
     * Create the factory for the kingdom model.
     *
     * @return KingdomFactory
     */
    protected static function newFactory()
    {
        return KingdomFactory::new();
    }

    /**
     * Return the owner's bonus from the passive Skill with the given effect type.
     *
     * @param int $passiveType
     * @return float
     */
    protected function getPercentageForPassive(int $passiveType): float
    {
        $character = $this->character;

        if (is_null($character)) {
            return 0.0;
        }

        $passive = $character->passiveSkills->filter(function ($passiveSkill) use ($passiveType) {
            return $passiveSkill->passiveSkill->effect_type === $passiveType;
        })->first();

        return $passive->current_level * $passive->passiveSkill->bonus_per_level;
    }
}
