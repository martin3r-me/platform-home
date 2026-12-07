{{-- Widget: Meine Signale (signals PersonSignalSummary) — offene, mir zugestellte
     Signale (bei mir + zu mir hochgekommen). Quittieren act-in-place, guarded über
     PersonSignalActions ($signalCanAct); sonst bleibt's beim jump-to-source. --}}
<x-home::widget title="Meine Signale" icon="heroicon-o-signal"
    :href="route('home.signale')" :action="'Alle' . (count($signalItems) > 0 ? ' · ' . count($signalItems) : '')"
    :badge="$signalCritical > 0 ? $signalCritical . ' kritisch' : null"
    :badgeClass="$signalCritical > 0 ? 'text-[color:var(--nx-danger)]' : ''">

    @if(!$signalsAvailable)
        <div class="px-4 py-3"><p class="text-xs text-[color:var(--nx-faint)]">Signale nicht verbunden.</p></div>
    @elseif(empty($signalItems))
        <div class="px-4 py-6"><x-nx-empty icon="heroicon-o-signal">Keine offenen Signale.</x-nx-empty></div>
    @else
        <ul class="divide-y divide-[color:var(--nx-line)]">
            @foreach(array_slice($signalItems, 0, 5) as $s)
                <li class="flex items-center gap-3 px-4 py-2.5">
                    @svg('heroicon-o-signal', 'h-4 w-4 shrink-0 text-[color:var(--nx-faint)]')
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm text-[color:var(--nx-text)]">{{ \Illuminate\Support\Str::limit($s['message'] ?: 'Signal', 90) }}</div>
                        @if(!empty($s['entity']) || !empty($s['set']))
                            <div class="truncate text-xs text-[color:var(--nx-faint)]">{{ $s['entity'] ?? $s['set'] }}</div>
                        @endif
                    </div>
                    @if(!empty($s['came_up']))
                        <span class="shrink-0 text-[11px] font-medium text-[color:var(--nx-warning)]">hochgekommen</span>
                    @endif
                    @if(!empty($s['severity_label']))
                        <x-nx-badge :variant="$s['severity_variant'] ?? 'neutral'">{{ $s['severity_label'] }}</x-nx-badge>
                    @endif
                    @if($signalCanAct)
                        <button type="button" wire:click="acknowledgeSignal({{ $s['id'] }})" wire:loading.attr="disabled" title="Quittieren"
                                class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-[color:var(--nx-line)] px-2 text-[11px] font-medium text-[color:var(--nx-muted)] transition-colors hover:border-[color:var(--nx-success)] hover:bg-[color:var(--nx-active)] hover:text-[color:var(--nx-success)]">
                            @svg('heroicon-o-check', 'h-3.5 w-3.5 shrink-0')
                            <span class="whitespace-nowrap">Quittieren</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-home::widget>
