<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Meine Signale" icon="heroicon-o-signal" />
    </x-slot>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Überblick" icon="heroicon-o-signal" width="w-72" :defaultOpen="true" side="left">
            <div class="space-y-6 p-4">
                <div>
                    <span class="px-1 text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Offen</span>
                    <div class="mt-1 space-y-0.5">
                        <x-nx-property-row icon="heroicon-o-signal" label="Gesamt">{{ $total }}</x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-arrow-trending-up" label="Zu mir hochgekommen">{{ $cameUp }}</x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-exclamation-triangle" label="Kritisch">{{ $critical }}</x-nx-property-row>
                    </div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-ui-page-container width="contained">
        <div class="mb-8 flex items-baseline justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-[color:var(--nx-text)]">Meine Signale</h1>
            <span class="text-sm text-[color:var(--nx-muted)] tabular-nums">{{ $total }} offen</span>
        </div>

        @if(!$available)
            <x-nx-callout variant="neutral" title="Kein Signal-Kontext">
                Das signals-Modul liefert deine Signale — hier ist es nicht verfügbar.
            </x-nx-callout>
        @elseif(empty($items))
            <x-nx-empty icon="heroicon-o-check-circle">
                Keine offenen Signale — nichts verlangt gerade deine Aufmerksamkeit. 🎉
            </x-nx-empty>
        @else
            @php
                $cameUpItems = array_values(array_filter($items, fn ($i) => $i['came_up']));
                $withMeItems = array_values(array_filter($items, fn ($i) => !$i['came_up']));
            @endphp

            <div class="space-y-8">
                @if(!empty($cameUpItems))
                    <x-nx-section icon="heroicon-o-arrow-trending-up" title="Zu mir hochgekommen" hint="zuerst">
                        <x-nx-card flush>
                            <ul class="divide-y divide-[color:var(--nx-line)]">
                                @foreach($cameUpItems as $s)
                                    @include('home::partials.signal-row', ['s' => $s, 'canAct' => $canAct])
                                @endforeach
                            </ul>
                        </x-nx-card>
                    </x-nx-section>
                @endif

                @if(!empty($withMeItems))
                    <x-nx-section icon="heroicon-o-signal" title="Bei mir" :hint="(string) count($withMeItems)">
                        <x-nx-card flush>
                            <ul class="divide-y divide-[color:var(--nx-line)]">
                                @foreach($withMeItems as $s)
                                    @include('home::partials.signal-row', ['s' => $s, 'canAct' => $canAct])
                                @endforeach
                            </ul>
                        </x-nx-card>
                    </x-nx-section>
                @endif
            </div>
        @endif
    </x-ui-page-container>
</x-ui-page>
