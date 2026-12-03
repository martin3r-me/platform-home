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
            </div>
        </x-slot>
    </x-nx-list-item>
</li>
