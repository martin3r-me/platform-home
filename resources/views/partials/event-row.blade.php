{{--
    Eine Veranstaltungs-Zeile in „Meine Veranstaltungen".
    Erwartet: $e (array aus PersonEventSummary::openForUser).
    Read-only: öffnet das Event im events-Modul (URL kommt aus dem Kontrakt).
--}}
<li>
    <x-nx-list-item
        :icon="$e['is_running'] ? 'heroicon-o-play' : 'heroicon-o-calendar-days'"
        :title="$e['title']"
        :subtitle="trim(collect([$e['customer'] ?? null, $e['location'] ?? null])->filter()->implode(' · ')) ?: null"
        :meta="$e['date_label']"
        :href="$e['url'] ?? null">
        <x-slot name="trailing">
            <div class="flex items-center gap-1.5">
                @if($e['is_running'])
                    <x-nx-badge variant="accent">Läuft</x-nx-badge>
                @elseif($e['is_today'])
                    <x-nx-badge variant="accent">Heute</x-nx-badge>
                @endif
                @if(!empty($e['status']))
                    <x-nx-badge variant="neutral">{{ $e['status'] }}</x-nx-badge>
                @endif
            </div>
        </x-slot>
    </x-nx-list-item>
</li>
