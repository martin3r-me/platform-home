<?php

namespace Platform\Home\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

/**
 * „Was ist in home los" — die persönliche Lage des aktuellen Users auf einen Blick:
 * offener Eingang (nach Kanal), Aufgaben, Ziele, Signale, Zeit (7 Tage), Check-in-Streak.
 *
 * Aggregiert dieselben Person*Summary-Kontrakte, die auch die Meins-Seiten speisen —
 * jeder Block ist einzeln guarded (class_exists + try/catch), ein fehlendes oder
 * brechendes Modul liefert null statt die ganze Übersicht zu kippen.
 */
class HomeOverviewTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'home.overview.GET';
    }

    public function getDescription(): string
    {
        return 'Gibt die persönliche Lage des aktuellen Users zurück: offener Eingang nach Kanal, '
            . 'Aufgaben (gesamt/überfällig/Frogs), anstehende Veranstaltungen (gesamt/heute/7 Tage), '
            . 'Ziele, Signale (bei mir/hochgekommen/kritisch), '
            . 'erfasste Zeit der letzten 7 Tage und Check-in-Streak. Nur-Lesen, ein Aufruf.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => new \stdClass(),
            'required' => [],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $user = $context->user;
        if (! $user) {
            return ToolResult::error('Kein User im Kontext gefunden.', 'AUTH_ERROR');
        }

        $userId = (int) $user->id;
        $teamId = $context->team?->id ?? $user->currentTeam?->id;

        return ToolResult::success([
            'team_id'  => $teamId,
            'inbox'    => $teamId ? $this->inbox($userId, (int) $teamId) : null,
            'tasks'    => $this->tasks($userId),
            'events'   => $this->events($userId),
            'goals'    => $this->goals($userId),
            'signals'  => $this->signals($userId),
            'time_7d'  => $this->time($userId),
            'checkin'  => $this->checkin($userId),
            'message'  => 'Persönliche Lage des aktuellen Users.',
        ]);
    }

    /** Offener Eingang nach Kanal (Core-Inbox). */
    private function inbox(int $userId, int $teamId): ?array
    {
        $contract = \Platform\Core\Inbox\Contracts\InboxQuery::class;
        if (! interface_exists($contract)) {
            return null;
        }
        try {
            $counts = app($contract)->openCountsForUser($userId, $teamId);
            $open = (int) ($counts['all'] ?? 0);
            unset($counts['all']);

            return ['open_total' => $open, 'by_channel' => $counts];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Offene Aufgaben (planner). */
    private function tasks(int $userId): ?array
    {
        return $this->summary(
            \Platform\Planner\Services\PersonTaskSummary::class,
            fn ($svc) => $svc->openForUser($userId),
            fn ($d) => [
                'total'   => (int) ($d['total'] ?? 0),
                'overdue' => (int) ($d['overdue'] ?? 0),
                'frogs'   => (int) ($d['frogs'] ?? 0),
            ],
        );
    }

    /** Anstehende Veranstaltungen (events). */
    private function events(int $userId): ?array
    {
        return $this->summary(
            \Platform\Events\Services\PersonEventSummary::class,
            fn ($svc) => $svc->openForUser($userId),
            fn ($d) => [
                'total' => (int) ($d['total'] ?? 0),
                'today' => (int) ($d['today'] ?? 0),
                'next7' => (int) ($d['next7'] ?? 0),
            ],
        );
    }

    /** Ziele (okr). */
    private function goals(int $userId): ?array
    {
        return $this->summary(
            \Platform\Okr\Services\PersonObjectiveSummary::class,
            fn ($svc) => $svc->forUser($userId),
            fn ($d) => [
                'total'     => (int) ($d['total'] ?? 0),
                'avg_score' => $d['avg_score'] ?? null,
            ],
        );
    }

    /** Signale (signals). */
    private function signals(int $userId): ?array
    {
        return $this->summary(
            \Platform\Signals\Services\PersonSignalSummary::class,
            fn ($svc) => $svc->openForUser($userId),
            fn ($d) => [
                'total'    => (int) ($d['total'] ?? 0),
                'came_up'  => (int) ($d['came_up'] ?? 0),
                'critical' => (int) ($d['critical'] ?? 0),
            ],
        );
    }

    /** Erfasste Zeit der letzten 7 Tage (organization). */
    private function time(int $userId): ?array
    {
        return $this->summary(
            \Platform\Organization\Services\PersonTimeSummary::class,
            fn ($svc) => $svc->lastDays($userId, 7),
            fn ($d) => ['total_minutes' => (int) ($d['total_minutes'] ?? 0)],
        );
    }

    /** Check-in-Streak (Core). */
    private function checkin(int $userId): ?array
    {
        $class = \Platform\Core\Models\Checkin::class;
        if (! class_exists($class)) {
            return null;
        }
        try {
            return ['streak' => (int) $class::currentStreak($userId)];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Guarded Aufruf eines Person*Summary-Services: fehlt die Klasse oder bricht der
     * Aufruf, kommt null zurück (ein Modul kippt nie die ganze Übersicht).
     */
    private function summary(string $class, callable $call, callable $shape): ?array
    {
        if (! class_exists($class)) {
            return null;
        }
        try {
            return $shape($call(resolve($class)));
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getMetadata(): array
    {
        return [
            'category'    => 'query',
            'tags'        => ['home', 'overview', 'eingang', 'aufgaben', 'veranstaltungen', 'ziele', 'signale', 'zeit'],
            'read_only'   => true,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level'  => 'safe',
            'idempotent'  => true,
            'output_schema' => [
                'type' => 'object',
                'properties' => [
                    'team_id' => ['type' => ['integer', 'null']],
                    'inbox'   => ['type' => ['object', 'null'], 'properties' => [
                        'open_total' => ['type' => 'integer'],
                        'by_channel' => ['type' => 'object'],
                    ]],
                    'tasks'   => ['type' => ['object', 'null']],
                    'events'  => ['type' => ['object', 'null']],
                    'goals'   => ['type' => ['object', 'null']],
                    'signals' => ['type' => ['object', 'null']],
                    'time_7d' => ['type' => ['object', 'null']],
                    'checkin' => ['type' => ['object', 'null']],
                ],
            ],
        ];
    }
}
