@extends('layouts.app')

@section('content')
    <x-core.layout.info-container>
        <x-core.page.title
            title="{{ $guideQuest->name }}"
            route="{{ route('completed.guide-quests', ['user' => auth()->user()->id]) }}"
            color="primary"
            link="Completed Guide Quests"
        ></x-core.page.title>

        <x-core.cards.card-with-title title="Info">
            <h3 class="mt-2 mb-4 text-sky-600 dark:text-sky-500">Requirements</h3>
            <x-core.separator.separator />
            <x-core.dl.dl class="mb-5">
                @if (! is_null($guideQuest->required_level))
                    <x-core.dl.dt>Required Player Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_event_goal_participation))
                    <x-core.dl.dt>Participate in the Event Goal and Kill # of Creatures:</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_event_goal_participation }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_game_map_id))
                    <x-core.dl.dt>Required Access To Map</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->game_map_name }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->skill_name))
                    <x-core.dl.dt>Required Skill</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->skill_name }}</x-core.dl.dd>
                    <x-core.dl.dt>Required Skill Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_skill_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->secondary_skill_name))
                    <x-core.dl.dt>Required Secondary Skill</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->secondary_skill_name }}</x-core.dl.dd>
                    <x-core.dl.dt>Required Secondary Skill Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_secondary_skill_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->skill_type_name))
                    <x-core.dl.dt>Required Skill Type</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->skill_type_name }}</x-core.dl.dd>
                    <x-core.dl.dt>Required Skill Type Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_skill_type_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->faction_name))
                    <x-core.dl.dt>Required Faction</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->faction_name }}</x-core.dl.dd>
                    <x-core.dl.dt>Required Faction Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_faction_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->be_on_game_map))
                    <x-core.dl.dt>Physically be on Map:</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_to_be_on_game_map_name }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->quest_name))
                    <x-core.dl.dt>Required Quest</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->quest_name }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_quest_item_id))
                    <x-core.dl.dt>Required Quest Item</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->quest_item_name }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->secondary_quest_item_id))
                    <x-core.dl.dt>Secondary Required Quest Item</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->secondary_quest_item_name }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_kingdoms))
                    <x-core.dl.dt>Required Kingdom Amount</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_kingdoms }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_kingdom_level))
                    <x-core.dl.dt>Required Kingdom Building Level (combined)</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_kingdom_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_kingdom_building_id))
                    <x-core.dl.dt>
                        Required Kingdom Building: {{ $guideQuest->kingdom_building_name }} to level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_kingdom_building_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_kingdom_units))
                    <x-core.dl.dt>Required Kingdom Units (combined)</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_kingdom_units }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_passive_skill))
                    <x-core.dl.dt>Required Passive Name</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->passive_name }}</x-core.dl.dd>
                    <x-core.dl.dt>Required Passive Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_passive_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_class_specials_equipped))
                    <x-core.dl.dt>Required Class Specials Equipped</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_class_specials_equipped }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_class_rank_level))
                    <x-core.dl.dt>Required Current Class Rank Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_class_rank_level }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_stats))
                    <x-core.dl.dt>Required Stats</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_stats) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_str))
                    <x-core.dl.dt>Required Strength</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_str) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_dex))
                    <x-core.dl.dt>Required Dexterity</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_dex) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_dur))
                    <x-core.dl.dt>Required Durability</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_dur) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_agi))
                    <x-core.dl.dt>Required Agility</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_agi) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_int))
                    <x-core.dl.dt>Required Intelligence</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_int) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_chr))
                    <x-core.dl.dt>Required Charisma</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_chr) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_focus))
                    <x-core.dl.dt>Required Focus</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_focus) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_specialty_type))
                    <x-core.dl.dt>Required Set Item Type</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_specialty_type }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_holy_stacks))
                    <x-core.dl.dt>Required Holy Stacks</x-core.dl.dt>
                    <x-core.dl.dd>{{ $guideQuest->required_holy_stacks }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_gold))
                    <x-core.dl.dt>Required Gold</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_gold) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_gold_dust))
                    <x-core.dl.dt>Required Gold Dust</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_gold_dust) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_shards))
                    <x-core.dl.dt>Required Shards</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_shards) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_copper_coins))
                    <x-core.dl.dt>Required Copper Coins</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_copper_coins) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_gold_bars))
                    <x-core.dl.dt>Required Gold Bars</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_gold_bars) }}</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_fame_level))
                    <x-core.dl.dt>Required Fame Level</x-core.dl.dt>
                    <x-core.dl.dd>{{ number_format($guideQuest->required_fame_level) }}</x-core.dl.dd>
                @endif

                @if ($guideQuest->must_be_pledged_to_faction)
                    <x-core.dl.dt>Must Be Pledged</x-core.dl.dt>
                    <x-core.dl.dd>Pledged to a faction</x-core.dl.dd>
                @endif

                @if ($guideQuest->must_be_assisting_npc)
                    <x-core.dl.dt>Must Be Assisting</x-core.dl.dt>
                    <x-core.dl.dd>Assisting a Faction Loyalty NPC</x-core.dl.dd>
                @endif

                @if (! is_null($guideQuest->required_batch_crafting_type) && ! is_null($guideQuest->required_batch_crafting_hours))
                    <x-core.dl.dt>Required Batch Crafting</x-core.dl.dt>
                    <x-core.dl.dd>
                        Run {{ $guideQuest->required_batch_crafting_type_name }} for at least {{ $guideQuest->required_batch_crafting_hours }} {{ $guideQuest->required_batch_crafting_hours === 1 ? 'hour' : 'hours' }}.</x-core.dl.dd>
                @endif

                @foreach ($guideQuest->required_batch_crafted_item_names as $requiredItem)
                    <x-core.dl.dt>Required Item</x-core.dl.dt>
                    <x-core.dl.dd>
                        Have {{ $requiredItem['amount'] }}x {{ $requiredItem['name'] }} of type {{ $requiredItem['type_name'] }} in
                        your {{ $requiredItem['source'] === 'alchemy_bag' ? 'alchemy bag' : 'inventory' }}{{ $requiredItem['must_be_enchanted'] ? ' with both a prefix and a suffix' : '' }}.
                    </x-core.dl.dd>
                @endforeach

                @if (! empty($guideQuest->required_batch_crafted_item_names))
                    <x-core.dl.dt>Item Consumption</x-core.dl.dt>
                    <x-core.dl.dd>These items are consumed when the guide quest is handed in.</x-core.dl.dd>
                @endif
            </x-core.dl.dl>

            <h3 class="mt-2 mb-4 text-sky-600 dark:text-sky-500">Rewards</h3>
            <x-core.separator.separator />
            <x-core.dl.dl class="my-4">
                <x-core.dl.dt>XP Reward</x-core.dl.dt>
                <x-core.dl.dd>{{ number_format($guideQuest->xp_reward ?? 0) }}</x-core.dl.dd>
                <x-core.dl.dt>Gold Reward</x-core.dl.dt>
                <x-core.dl.dd>{{ number_format($guideQuest->gold_reward ?? 0) }}</x-core.dl.dd>
                <x-core.dl.dt>Gold Dust Reward</x-core.dl.dt>
                <x-core.dl.dd>{{ number_format($guideQuest->gold_dust_reward ?? 0) }}</x-core.dl.dd>
                <x-core.dl.dt>Shards Reward</x-core.dl.dt>
                <x-core.dl.dd>{{ number_format($guideQuest->shards_reward ?? 0) }}</x-core.dl.dd>
            </x-core.dl.dl>
        </x-core.cards.card-with-title>

        @foreach (['Intro' => $introBlocks, 'Desktop Instructions' => $desktopInstructions, 'Mobile Instructions' => $mobileInstructions] as $contentTitle => $contentBlocks)
            <x-core.cards.card-with-title :title="$contentTitle">
                <div class="space-y-6">
                    @forelse ($contentBlocks as $block)
                        @if (! empty($block['image_url']))
                            <div class="grid items-start gap-4 md:grid-cols-5 md:gap-8">
                                <div class="md:col-span-2">
                                    <div class="aspect-video overflow-hidden rounded-md bg-gray-100 ring-1 ring-gray-300 dark:bg-gray-800 dark:ring-gray-700">
                                        <img
                                            src="{{ $block['image_url'] }}"
                                            alt=""
                                            class="h-full w-full object-cover"
                                        />
                                    </div>
                                </div>
                                <div class="md:col-span-3">
                                    <div class="prose dark:prose-invert max-w-none text-left">
                                        {!! $block['content_html'] !!}
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mx-auto w-full md:w-2/3">
                                <div class="prose dark:prose-invert max-w-none text-left">
                                    {!! $block['content_html'] !!}
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="text-center text-sm text-gray-700 dark:text-gray-400">No content yet.</div>
                    @endforelse
                </div>
            </x-core.cards.card-with-title>
        @endforeach
    </x-core.layout.info-container>
@endsection
