{{-- Widget: Anstehende Veranstaltungen (events PersonEventSummary), laufende/heutige zuerst. --}}
<x-home::widget title="Anstehende Veranstaltungen" icon="heroicon-o-calendar-days"
    :href="route('home.veranstaltungen')" :action="'Alle' . ($eventTotal > 0 ? ' · ' . $eventTotal : '')"
    :badge="$eventToday > 0 ? $eventToday . ' heute' : ($eventNext7 > 0 ? $eventNext7 . ' in 7 Tagen' : null)"
    :badgeClass="$eventToday > 0 ? 'text-[color:var(--nx-accent,var(--nx-text))]' : ''">

    @if(!$eventsAvailable)
        <div class="px-4 py-3"><p class="text-xs text-[color:var(--nx-faint)]">Veranstaltungen nicht verbunden.</p></div>
    @elseif(empty($eventItems))
        <div class="px-4 py-6"><x-nx-empty icon="heroicon-o-calendar-days">Keine anstehenden Veranstaltungen.</x-nx-empty></div>
    @else
        <ul class="divide-y divide-[color:var(--nx-line)]">
            @foreach($eventItems as $e)
                <li class="flex items-start gap-3 px-4 py-2.5">
                    @svg(($e['is_running'] ?? false) ? 'heroicon-o-play' : 'heroicon-o-calendar-days', 'mt-0.5 h-4 w-4 shrink-0 ' . (($e['is_running'] ?? false) ? 'text-[color:var(--nx-accent,var(--nx-faint))]' : 'text-[color:var(--nx-faint)]'))
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm text-[color:var(--nx-text)]">{{ $e['title'] ?? 'Veranstaltung' }}</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-[color:var(--nx-faint)]">
                            @php $sub = trim(collect([$e['customer'] ?? null, $e['location'] ?? null])->filter()->implode(' · ')); @endphp
                            @if($sub !== '')<span class="truncate">{{ $sub }}</span>@endif
                            @if(!empty($e['date_label']))
                                @if($sub !== '')<span>·</span>@endif
                                <span class="{{ ($e['is_running'] ?? false) ? 'text-[color:var(--nx-accent,var(--nx-muted))]' : '' }}">{{ $e['date_label'] }}</span>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-home::widget>
