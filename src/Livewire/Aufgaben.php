<?php

namespace Platform\Home\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Meine Aufgaben – offene, mir zugewiesene To-dos aus planner (Frogs zuerst).
 * Konsumiert den planner-Kontrakt PersonTaskSummary::openForUser (kein direkter
 * Modellzugriff); fehlt planner, bleibt die Ansicht leer statt zu brechen.
 */
class Aufgaben extends Component
{
    public bool $available = true;

    /** @var array<int, array<string,mixed>> */
    public array $items = [];

    public int $total = 0;
    public int $overdue = 0;
    public int $frogs = 0;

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

        $svcClass = \Platform\Planner\Services\PersonTaskSummary::class;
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

        $this->items   = $data['items'] ?? [];
        $this->total   = (int) ($data['total'] ?? 0);
        $this->overdue = (int) ($data['overdue'] ?? 0);
        $this->frogs   = (int) ($data['frogs'] ?? 0);
    }

    /**
     * Aufgabe act-in-place erledigen (planner PersonTaskActions). Danach neu laden,
     * damit sie aus der Liste fällt. Fehlt die Naht, passiert nichts (guarded).
     */
    public function complete(int $id): void
    {
        $this->runAction(fn ($svc, $userId) => $svc->complete($userId, $id));
    }

    /**
     * Aufgabe verschieben: 'tomorrow' | 'next-week' | 'clear' (Fälligkeit leeren).
     */
    public function snooze(int $id, string $preset): void
    {
        $date = match ($preset) {
            'tomorrow'  => now()->addDay()->toDateString(),
            'next-week' => now()->addWeek()->startOfWeek()->toDateString(),
            'clear'     => null,
            default     => null,
        };

        $this->runAction(fn ($svc, $userId) => $svc->reschedule($userId, $id, $date));
    }

    /**
     * Gemeinsame guarded Ausführung einer Aktion über die planner-Naht
     * PersonTaskActions (class_exists + try/catch), danach load().
     */
    private function runAction(callable $call): void
    {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }

        $svcClass = \Platform\Planner\Services\PersonTaskActions::class;
        if (!class_exists($svcClass)) {
            return;
        }

        try {
            $call(resolve($svcClass), $userId);
        } catch (\Throwable $e) {
            // Aktion fehlgeschlagen — Liste bleibt, kein Bruch.
        }

        $this->load();
    }

    public function render()
    {
        return view('home::livewire.aufgaben')->layout('platform::layouts.app');
    }
}
