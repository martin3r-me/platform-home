<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Meine Veranstaltungen" icon="heroicon-o-calendar-days" />
    </x-slot>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Überblick" icon="heroicon-o-calendar-days" width="w-72" :defaultOpen="true" side="left">
            <div class="space-y-6 p-4">
                <div>
                    <span class="px-1 text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Anstehend</span>
                    <div class="mt-1 space-y-0.5">
                        <x-nx-property-row icon="heroicon-o-calendar-days" label="Gesamt">{{ $total }}</x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-play" label="Heute/läuft">{{ $today }}</x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-clock" label="Nächste 7 Tage">{{ $next7 }}</x-nx-property-row>
                    </div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-ui-page-container width="contained">
        <div class="mb-8 flex items-baseline justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-[color:var(--nx-text)]">Meine Veranstaltungen</h1>
            <span class="text-sm text-[color:var(--nx-muted)] tabular-nums">{{ $total }} anstehend</span>
        </div>

        @if(!$available)
            <x-nx-callout variant="neutral" title="Kein Veranstaltungs-Kontext">
                Das events-Modul liefert deine Veranstaltungen — hier ist es nicht verfügbar.
            </x-nx-callout>
        @elseif(empty($items))
            <x-nx-empty icon="heroicon-o-calendar-days">
                Keine anstehenden Veranstaltungen, für die du zuständig bist.
            </x-nx-empty>
        @else
            @php
                $runningItems = array_values(array_filter($items, fn ($i) => $i['is_running']));
                $restItems    = array_values(array_filter($items, fn ($i) => !$i['is_running']));
            @endphp

            <div class="space-y-8">
                @if(!empty($runningItems))
                    <x-nx-section icon="heroicon-o-play" title="Heute / läuft" hint="zuerst">
                        <x-nx-card flush>
                            <ul class="divide-y divide-[color:var(--nx-line)]">
                                @foreach($runningItems as $e)
                                    @include('home::partials.event-row', ['e' => $e])
                                @endforeach
                            </ul>
                        </x-nx-card>
                    </x-nx-section>
                @endif

                @if(!empty($restItems))
                    <x-nx-section icon="heroicon-o-calendar-days" title="Anstehend" :hint="(string) count($restItems)">
                        <x-nx-card flush>
                            <ul class="divide-y divide-[color:var(--nx-line)]">
                                @foreach($restItems as $e)
                                    @include('home::partials.event-row', ['e' => $e])
                                @endforeach
                            </ul>
                        </x-nx-card>
                    </x-nx-section>
                @endif
            </div>
        @endif
    </x-ui-page-container>
</x-ui-page>
