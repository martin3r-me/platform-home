<?php

namespace Platform\Home\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Meine Veranstaltungen – anstehende Events, für die ich zuständig bin.
 * Konsumiert den events-Kontrakt PersonEventSummary::openForUser (kein direkter
 * Modellzugriff); fehlt events, bleibt die Ansicht leer statt zu brechen.
 */
class Veranstaltungen extends Component
{
    public bool $available = true;

    /** @var array<int, array<string,mixed>> */
    public array $items = [];

    public int $total = 0;
    public int $today = 0;
    public int $next7 = 0;

    public function mount(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $userId = Auth::id();
        if (! $userId) {
            return;
        }

        $svcClass = \Platform\Events\Services\PersonEventSummary::class;
        if (! class_exists($svcClass)) {
            $this->available = false;
            return;
        }

        try {
            $data = resolve($svcClass)->openForUser($userId);
        } catch (\Throwable $e) {
            $this->available = false;
            return;
        }

        $this->items = $data['items'] ?? [];
        $this->total = (int) ($data['total'] ?? 0);
        $this->today = (int) ($data['today'] ?? 0);
        $this->next7 = (int) ($data['next7'] ?? 0);
    }

    public function render()
    {
        return view('home::livewire.veranstaltungen')->layout('platform::layouts.app');
    }
}
