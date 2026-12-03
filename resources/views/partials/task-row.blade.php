{{--
    Eine Aufgaben-Zeile in „Meine Aufgaben".
    Erwartet: $t (array aus PersonTaskSummary::openForUser).
    Act-in-place: Erledigt (planner complete) + Verschieben (reschedule) direkt hier.
--}}
<li>
    <x-nx-list-item
        :icon="$t['is_frog'] ? 'heroicon-o-bolt' : 'heroicon-o-clipboard-document-check'"
        :title="$t['title']"
        :subtitle="$t['project']"
        :meta="$t['due_label']">
        <x-slot name="trailing">
            <div class="flex items-center gap-1.5">
                @if(($t['priority'] ?? null) === 'high')
                    <x-nx-badge variant="warning">Hoch</x-nx-badge>
                @endif
                @if($t['is_frog'])
                    <x-nx-badge variant="accent">Frog</x-nx-badge>
                @endif

                <button type="button" wire:click="complete({{ $t['id'] }})" wire:loading.attr="disabled"
                        title="Erledigt"
                        class="inline-flex h-7 items-center gap-1 rounded-md border border-[color:var(--nx-line)] px-2 text-[11px] font-medium text-[color:var(--nx-muted)] transition-colors hover:border-[color:var(--nx-success)] hover:bg-[color:var(--nx-active)] hover:text-[color:var(--nx-success)]">
                    @svg('heroicon-o-check', 'h-3.5 w-3.5 shrink-0')
                    <span class="whitespace-nowrap">Erledigt</span>
                </button>

                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" title="Verschieben"
                            class="inline-flex h-7 items-center gap-1 rounded-md border border-[color:var(--nx-line)] px-2 text-[11px] font-medium text-[color:var(--nx-muted)] transition-colors hover:border-[color:var(--nx-accent)] hover:bg-[color:var(--nx-active)] hover:text-[color:var(--nx-text)]">
                        @svg('heroicon-o-calendar', 'h-3.5 w-3.5 shrink-0')
                        <span class="whitespace-nowrap">Verschieben</span>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" x-transition.opacity.duration.100ms
                         class="absolute right-0 z-20 mt-1 w-44 overflow-hidden rounded-[10px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] py-1 shadow-sm">
                        <div class="px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">Fällig setzen</div>
                        @foreach(['Morgen' => 'tomorrow', 'Nächste Woche' => 'next-week', 'Kein Datum' => 'clear'] as $label => $preset)
                            <button type="button" wire:click="snooze({{ $t['id'] }}, '{{ $preset }}')" @click="open = false"
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]">
                                @svg('heroicon-o-calendar', 'h-3.5 w-3.5 shrink-0 text-[color:var(--nx-faint)]')
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-slot>
    </x-nx-list-item>
</li>
