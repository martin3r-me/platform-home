<?php

namespace Platform\Home\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Meine Signale – offene, mir zugestellte Signale aus dem signals-Modul
 * (bei mir + zu mir hochgekommen, dringendste zuerst). Konsumiert den
 * signals-Kontrakt PersonSignalSummary::openForUser (kein direkter Modellzugriff);
 * fehlt signals, bleibt die Ansicht leer statt zu brechen. Jump-to-source ins Signal.
 */
class Signale extends Component
{
    public bool $available = true;

    /** @var array<int, array<string,mixed>> */
    public array $items = [];

    public int $total = 0;
    public int $cameUp = 0;
    public int $critical = 0;

    /** Act-in-place verfügbar? Nur wenn die signals-Schreibnaht existiert. */
    public bool $canAct = false;

    public function mount(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }

        $svcClass = \Platform\Signals\Services\PersonSignalSummary::class;
        if (!class_exists($svcClass)) {
            $this->available = false;
            return;
        }

        try {
            $data = resolve($svcClass)->openForUser($userId);
        } catch (\Throwable $e) {
            $this->available = false;
            return;
        }

        $this->items    = $data['items'] ?? [];
        $this->total    = (int) ($data['total'] ?? 0);
        $this->cameUp   = (int) ($data['came_up'] ?? 0);
        $this->critical = (int) ($data['critical'] ?? 0);

        $this->canAct = class_exists(\Platform\Signals\Services\PersonSignalActions::class);
    }

    /**
     * Signal quittieren (open → acknowledged) über die signals-Naht
     * PersonSignalActions, guarded. Fehlt die Naht, passiert nichts — der Button
     * erscheint dann gar nicht erst (canAct=false). Danach neu laden.
     */
    public function acknowledge(int $id): void
    {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }
        $svcClass = \Platform\Signals\Services\PersonSignalActions::class;
        if (!class_exists($svcClass)) {
            return;
        }
        try {
            resolve($svcClass)->acknowledge($userId, $id);
        } catch (\Throwable $e) {
            return;
        }
        $this->load();
    }

    public function render()
    {
        return view('home::livewire.signale')->layout('platform::layouts.app');
    }
}
