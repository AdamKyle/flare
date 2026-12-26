<?php

namespace Tests\Unit\Game\Messages\Builder;

use App\Game\Messages\Builders\ServerMessageBuilder;
use App\Game\Messages\Types\CharacterMessageTypes;
use App\Game\Messages\Types\ChatMessageTypes;
use App\Game\Messages\Types\CraftingMessageTypes;
use App\Game\Messages\Types\CurrenciesMessageTypes;
use App\Game\Messages\Types\LotteryMessageType;
use App\Game\Messages\Types\MapMessageTypes;
use Tests\TestCase;

class ServerMessageBuilderTest extends TestCase
{
    public function test_gold_dust_gain_names_the_amount_and_the_new_total(): void
    {
        $this->assertSame(
            'You gained: 10 Gold Dust! Your new total is: 110.',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CurrenciesMessageTypes::GOLD_DUST, 10, 110),
        );
    }

    public function test_shards_gain_names_the_amount_and_the_new_total(): void
    {
        $this->assertSame(
            'You gained: 5 Shards! Your new total is: 15.',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CurrenciesMessageTypes::SHARDS, 5, 15),
        );
    }

    public function test_copper_coins_gain_names_the_amount_and_the_new_total(): void
    {
        $this->assertSame(
            'You gained: 3 Copper Coins! Your new total is: 9.',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CurrenciesMessageTypes::COPPER_COINS, 3, 9),
        );
    }

    public function test_gold_rush_names_the_bonus_and_the_new_gold(): void
    {
        $this->assertSame(
            'Gold Rush! Your gold has increased by: 50 Gold! 5% of your battle gold reward has been awarded to you. You now have: 1050 Gold!',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CurrenciesMessageTypes::GOLD_RUSH, 50, 1050),
        );
    }

    public function test_new_damage_stat_names_the_stat(): void
    {
        $this->assertSame(
            'The Creator has changed your classes damage stat to: str. Please adjust your gear accordingly for maximum damage.',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CharacterMessageTypes::NEW_DAMAGE_STAT, 'str'),
        );
    }

    public function test_lotto_max_names_the_gold_dust_won(): void
    {
        $this->assertSame(
            'You won the daily Gold Dust Lottery! Congrats! You won: 1000 Gold Dust',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(LotteryMessageType::LOTTO_MAX, 1000),
        );
    }

    public function test_daily_lottery_names_the_gold_dust_won(): void
    {
        $this->assertSame(
            'You got: 20 Gold Dust from the daily lottery',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(LotteryMessageType::DAILY_LOTTERY, 20),
        );
    }

    public function test_transmuted_names_the_new_item(): void
    {
        $this->assertSame(
            'You transmuted a new: Potion It shines with a powerful glow!',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CraftingMessageTypes::TRANSMUTED, 'Potion'),
        );
    }

    public function test_crafted_gem_names_the_gem(): void
    {
        $this->assertSame(
            'You buff, polish, cut, inspect and are finally proud to call this gem your own! You created a: Ruby',
            resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CraftingMessageTypes::CRAFTED_GEM, 'Ruby'),
        );
    }

    public function test_an_empty_chat_message_is_explained(): void
    {
        $this->assertSame('Your message cannot be empty.', resolve(ServerMessageBuilder::class)->build(ChatMessageTypes::INVALID_MESSAGE_LENGTH));
    }

    public function test_moving_too_soon_points_at_the_timer(): void
    {
        $this->assertSame('Please wait for the timer (beside movement options) to state: Ready!', resolve(ServerMessageBuilder::class)->build(MapMessageTypes::CANT_MOVE));
    }

    public function test_a_blocked_direction_is_explained(): void
    {
        $this->assertSame('You cannot go that way.', resolve(ServerMessageBuilder::class)->build(MapMessageTypes::CANNOT_MOVE_UP));
    }

    public function test_chatting_too_much_asks_the_player_to_slow_down(): void
    {
        $this->assertSame('You can only chat so much in a one minute window. Slow down!', resolve(ServerMessageBuilder::class)->build(ChatMessageTypes::CHATTING_TO_MUCH));
    }

    public function test_gold_capped_explains_the_gold_limit(): void
    {
        $this->assertSame(
            'You are gold capped! Max gold a character can hold is two trillion. If you have kingdoms try depositing some of it or buying gold bars or maybe spend some of it?',
            resolve(ServerMessageBuilder::class)->build(CurrenciesMessageTypes::GOLD_CAPPED),
        );
    }
}
