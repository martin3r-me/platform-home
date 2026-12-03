{{--
    Eine Signal-Zeile in „Meine Signale".
    Erwartet: $s (array aus PersonSignalSummary::openForUser).
--}}
<li>
    <x-nx-list-item
        icon="heroicon-o-signal"
        :title="\Illuminate\Support\Str::limit($s['message'] ?: 'Signal', 140)"
        :subtitle="$s['entity'] ?? $s['set']"
        :meta="$s['since_label']"
        :href="$s['url']">
        <x-slot name="trailing">
            <div class="flex items-center gap-1.5">
                @if(($s['escalation_level'] ?? 0) > 0)
                    <x-nx-badge variant="warning">Stufe {{ $s['escalation_level'] }}</x-nx-badge>
                @endif
                <x-nx-badge :variant="$s['severity_variant']">{{ $s['severity_label'] }}</x-nx-badge>
                @if($canAct ?? false)
                    <button type="button" wire:click="acknowledge({{ $s['id'] }})" @click.stop.prevent
                            wire:loading.attr="disabled" title="Quittieren"
                            class="relative z-10 inline-flex h-7 items-center gap-1 rounded-md border border-[color:var(--nx-line)] px-2 text-[11px] font-medium text-[color:var(--nx-muted)] transition-colors hover:border-[color:var(--nx-success)] hover:bg-[color:var(--nx-active)] hover:text-[color:var(--nx-success)]">
                        @svg('heroicon-o-check', 'h-3.5 w-3.5 shrink-0')
                        <span class="whitespace-nowrap">Quittieren</span>
                    </button>
                @endif
            </div>
        </x-slot>
    </x-nx-list-item>
</li>
