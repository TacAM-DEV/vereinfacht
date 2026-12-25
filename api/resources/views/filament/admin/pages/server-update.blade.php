@php
    $commit = config('app.commit');
    $repository = rtrim(config('app.repository_url'), '/');
    $short = fn (?string $value) => $value ? substr($value, 0, 7) : '–';
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->isoFormat('L LT') : '–';
@endphp

<x-filament-panels::page>
    <div class="grid gap-6" wire:poll.10s>
        <x-filament::section :heading="__('server-update.version')">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('server-update.installed') }}</dt>
                    <dd class="mt-1 font-medium">
                        @if ($commit)
                            <x-filament::link :href="$repository . '/commit/' . $commit" target="_blank" rel="noopener">{{ $short($commit) }}</x-filament::link>
                            <span class="text-gray-500 dark:text-gray-400">({{ $date(config('app.commit_date')) }})</span>
                        @else
                            {{ __('server-update.unknown_version') }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('server-update.latest') }}</dt>
                    <dd class="mt-1 font-medium">
                        @if ($check)
                            <x-filament::link :href="$repository . '/commit/' . $check->latest_commit" target="_blank" rel="noopener">{{ $short($check->latest_commit) }}</x-filament::link>
                            <span class="text-gray-500 dark:text-gray-400">({{ $check->branch }})</span>
                        @else
                            –
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('server-update.last_check') }}</dt>
                    <dd class="mt-1 font-medium">{{ $check?->checked_at->diffForHumans() ?? '–' }}</dd>
                </div>
            </dl>

            <div class="mt-6">
                @if ($openUpdate)
                    <x-filament::badge color="info" class="w-fit">
                        {{ $openUpdate->step ? __('server-update.steps.' . $openUpdate->step) : __('server-update.statuses.' . $openUpdate->status->value) }}
                    </x-filament::badge>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('server-update.running_hint') }}</p>
                @elseif (! $check?->isActive())
                    <x-filament::badge color="warning" class="w-fit">{{ __('server-update.not_set_up') }}</x-filament::badge>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('server-update.not_set_up_hint') }}
                        <x-filament::link :href="$repository . '/blob/main/docs/hosting.md#updating'" target="_blank" rel="noopener">{{ __('server-update.guide') }}</x-filament::link>
                    </p>
                @elseif ($check->hasUpdate())
                    <x-filament::badge color="warning" class="w-fit">{{ __('server-update.available') }}</x-filament::badge>
                @else
                    <x-filament::badge color="success" class="w-fit">{{ __('server-update.up_to_date') }}</x-filament::badge>
                @endif
            </div>
        </x-filament::section>

        @if ($check?->hasUpdate() && count($check->changes) > 0)
            <x-filament::section :heading="__('server-update.changes')" collapsible>
                <ul class="grid gap-2 text-sm">
                    @foreach ($check->changes as $change)
                        <li class="flex gap-3">
                            <x-filament::link :href="$repository . '/commit/' . $change['commit']" target="_blank" rel="noopener">{{ $short($change['commit']) }}</x-filament::link>
                            <span>{{ $change['subject'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif

        @if ($history->isNotEmpty())
            <x-filament::section :heading="__('server-update.history')">
                <ul class="divide-y divide-gray-200 text-sm dark:divide-white/10">
                    @foreach ($history as $update)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                            <x-filament::badge :color="$update->status->color()">{{ __('server-update.statuses.' . $update->status->value) }}</x-filament::badge>
                            <span>{{ $date($update->created_at) }}</span>
                            <span>{{ $short($update->from_commit) }} → {{ $short($update->to_commit) }}</span>
                            <span class="text-gray-500 dark:text-gray-400">{{ $update->user?->name ?? __('server-update.started_on_server') }}</span>
                            @if ($update->message)
                                <span class="w-full text-gray-500 dark:text-gray-400">{{ $update->message }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
