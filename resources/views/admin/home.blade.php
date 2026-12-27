@extends('layouts.admin')

@section('content')
    <x-core.layout.info-container>
        <div class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <x-core.cards.card>
                <i class="fas fa-bug text-red-500"></i>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-3xl font-bold text-black dark:text-white">{{ $bugsCount }}</h4>
                        <a href="admin/feedback/bugs" class="text-meta-7 text-sm font-medium">Bugs Count</a>
                    </div>
                    <div class="text-meta-3 text-right text-sm font-medium">
                        <span>{{ $bugsPercentage }}%</span>
                        <div class="text-xs text-gray-700 dark:text-gray-400">Last 7 days share</div>
                    </div>
                </div>
            </x-core.cards.card>

            <x-core.cards.card>
                <i class="far fa-lightbulb text-yellow-500 dark:text-yellow-400"></i>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-3xl font-bold text-black dark:text-white">{{ $suggestionCount }}</h4>
                        <a href="admin/feedback/suggestions" class="text-meta-7 text-sm font-medium"
                            >Suggestions Count</a>
                    </div>
                    <div class="text-meta-3 text-right text-sm font-medium">
                        <span>{{ $suggestionPercentage }}%</span>
                        <div class="text-xs text-gray-700 dark:text-gray-400">Last 7 days share</div>
                    </div>
                </div>
            </x-core.cards.card>

            <x-core.cards.card>
                <i class="fas fa-layer-group text-blue-500"></i>
                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-3xl font-bold text-black dark:text-white">
                                {{ $rewardQueueSummary['queued'] }}
                            </h4>
                            <a
                                href="{{ route('admin.character-reward-queue') }}"
                                class="text-meta-7 text-sm font-medium"
                            >
                                Character Reward Queue
                            </a>
                        </div>
                        <span class="text-xs text-gray-700 dark:text-gray-400">
                            {{ $rewardQueueSummary['processing'] }} processing
                        </span>
                    </div>
                    <div
                        class="mt-3 flex h-10 items-end gap-1 overflow-hidden"
                        aria-label="Reward requests created in the last hour"
                    >
                        @forelse ($rewardQueueLastHour as $point)
                            @php
                                $volume = $point['pending'] + $point['processing'] + $point['completed'] + $point['failed'];
                            @endphp
                            <span
                                class="min-w-[2px] flex-1 rounded-t bg-blue-500"
                                style="height: {{ max(4, min(40, $volume * 4)) }}px"
                                title="{{ $point['period'] }}: {{ $volume }}"
                            ></span>
                        @empty
                            <span class="text-xs text-gray-700 dark:text-gray-400">No requests in the last hour.</span>
                        @endforelse
                    </div>
                </div>
            </x-core.cards.card>

            <x-core.cards.card>
                <i class="fas fa-map-marked-alt text-green-500"></i>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-3xl font-bold text-black dark:text-white">{{ $exploringCount }}</h4>
                        <a href="{{ route('admin.monitoring.exploration') }}" class="text-meta-7 text-sm font-medium">
                            Characters Exploring
                        </a>
                    </div>
                </div>
            </x-core.cards.card>

            <x-core.cards.card>
                <i class="fas fa-handshake text-purple-500"></i>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-3xl font-bold text-black dark:text-white">{{ $factionLoyaltyCount }}</h4>
                        <a
                            href="{{ route('admin.monitoring.faction-loyalty') }}"
                            class="text-meta-7 text-sm font-medium"
                        >
                            Characters in Faction Loyalty
                        </a>
                    </div>
                </div>
            </x-core.cards.card>

            <x-core.cards.card>
                <i class="fas fa-dungeon text-orange-500"></i>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-3xl font-bold text-black dark:text-white">{{ $delveCount }}</h4>
                        <a href="{{ route('admin.monitoring.delve') }}" class="text-meta-7 text-sm font-medium">
                            Characters in Delve
                        </a>
                    </div>
                </div>
            </x-core.cards.card>
            <div class="grid gap-3 sm:col-span-2 lg:grid-cols-2 xl:col-span-3">
                <x-core.cards.card>
                    <i class="fas fa-hammer text-indigo-500"></i>
                    <div class="mt-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-3xl font-bold text-black dark:text-white">
                                    {{ $batchCraftingSummary['active'] }}
                                </h4>
                                <a
                                    href="{{ route('admin.monitoring.batch-crafting') }}"
                                    class="text-meta-7 text-sm font-medium"
                                >
                                    Batch Crafting Monitoring
                                </a>
                            </div>
                            <span class="text-xs text-gray-700 dark:text-gray-400">
                                {{ $batchCraftingSummary['total_runs'] }} runs
                            </span>
                        </div>
                        <div
                            class="mt-3 flex h-10 items-end gap-1 overflow-hidden"
                            aria-label="Batch crafting runs in the selected period"
                        >
                            @forelse ($batchCraftingChart as $point)
                                @php
                                    $volume = $point['runs'] + $point['crafted'] + $point['failed'];
                                @endphp
                                <span
                                    class="min-w-[2px] flex-1 rounded-t bg-indigo-500"
                                    style="height: {{ max(4, min(40, $volume * 4)) }}px"
                                    title="{{ $point['period'] }}: {{ $volume }}"
                                ></span>
                            @empty
                                <span class="text-xs text-gray-700 dark:text-gray-400">No batch crafting runs in this period.</span>
                            @endforelse
                        </div>
                    </div>
                </x-core.cards.card>

                <x-core.cards.card>
                    <i class="fas fa-file-alt text-gray-700 dark:text-gray-400"></i>
                    <div class="mt-4 flex items-center justify-between">
                        <div>
                            <h4 class="text-lg font-semibold text-black dark:text-white">Application Logs</h4>
                            <a href="{{ route('admin.monitoring.logs') }}" class="text-meta-7 text-sm font-medium">
                                View Logs Dashboard
                            </a>
                        </div>
                    </div>
                </x-core.cards.card>
            </div>
        </div>

        <div class="my-5">
            <div id="administrator-chat"></div>
        </div>
    </x-core.layout.info-container>
@endsection
