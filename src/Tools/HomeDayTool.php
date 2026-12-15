<?php

namespace Platform\Home\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

/**
 * „Mein Tag" — führend statt zählend. Wo home.overview.GET Zahlen liefert, liefert
 * dieses Tool eine PRIORISIERTE, ACTIONABLE Worklist: das Dringende zuerst, und zu
 * jedem Eintrag das Verb, mit dem ein Agent es erledigt. Damit kann ein Agent „mach
 * das Offensichtliche" fahren, ohne erst vier Module einzeln abzufragen.
 *
 * Reihenfolge: überfällige Aufgaben → hochgekommene/kritische Signale → Frogs →
 * Eingang-Rückstand → heutige Termine. Jeder Block ist guarded (class_exists +
 * try/catch) — ein fehlendes Modul lässt den Rest stehen.
 */
class HomeDayTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'home.day.GET';
    }

    public function getDescription(): string
    {
        return 'Mein Tag als priorisierte, actionable Worklist: überfällige Aufgaben, '
            . 'hochgekommene/kritische Signale, Frogs, Eingang-Rückstand, heutige Termine und '
            . 'anstehende Veranstaltungen (heute/laufend) — das Dringende zuerst, je mit dem '
            . 'Tool-Verb zum Erledigen. Nur-Lesen.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => (object) [
                'limit' => [
                    'type' => 'integer',
                    'description' => 'Maximale Zahl der Worklist-Einträge (Default 12).',
                    'minimum' => 1,
                    'maximum' => 50,
                ],
            ],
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
        $limit = max(1, min(50, (int) ($arguments['limit'] ?? 12)));

        $worklist = [];

        // 1 + 3: Aufgaben — überfällige zuerst (prio 1), Frogs danach (prio 3).
        foreach ($this->tasks($userId) as $t) {
            $overdue = (bool) ($t['is_overdue'] ?? false);
            $frog = (bool) ($t['is_frog'] ?? false);
            if (! $overdue && ! $frog) {
                continue;
            }
            $worklist[] = [
                'kind'     => 'task',
                'id'       => (int) $t['id'],
                'title'    => (string) ($t['title'] ?? 'Aufgabe'),
                'priority' => $overdue ? 1 : 3,
                'why'      => $overdue ? 'überfällig' : 'Frog',
                'action'   => ['tool' => 'planner.tasks.PUT', 'args' => ['task_id' => (int) $t['id'], 'lifecycle_state' => 'erledigt']],
            ];
        }

        // 2: Signale — hochgekommen oder kritisch.
        foreach ($this->signals($userId) as $s) {
            $cameUp = (bool) ($s['came_up'] ?? false);
            $critical = in_array($s['severity'] ?? null, ['critical', 'algedonic'], true);
            if (! $cameUp && ! $critical) {
                continue;
            }
            $worklist[] = [
                'kind'     => 'signal',
                'id'       => (int) $s['id'],
                'title'    => (string) ($s['message'] ?? 'Signal'),
                'priority' => 2,
                'why'      => $cameUp ? 'zu mir hochgekommen' : 'kritisch',
                'action'   => ['tool' => 'signals.signals.PUT', 'args' => ['id' => (int) $s['id'], 'status' => 'acknowledged']],
            ];
        }

        // Nach Priorität stabil sortieren, dann kürzen.
        usort($worklist, fn ($a, $b) => $a['priority'] <=> $b['priority']);
        $worklist = array_slice($worklist, 0, $limit);

        $inbox = $teamId ? $this->inbox($userId, (int) $teamId) : null;
        $checkin = $this->checkin($userId);

        return ToolResult::success([
            'team_id'  => $teamId,
            'focus'    => $worklist[0] ?? null,
            'worklist' => $worklist,
            'inbox'    => $inbox,
            'calendar' => $this->calendarToday($userId),
            'events'   => $this->events($userId),
            'checkin'  => $checkin,
            'message'  => $this->headline($worklist, $inbox, $checkin),
        ]);
    }

    /** @return array<int,array<string,mixed>> */
    private function tasks(int $userId): array
    {
        return $this->items(
            \Platform\Planner\Services\PersonTaskSummary::class,
            fn ($svc) => $svc->openForUser($userId),
        );
    }

    /** @return array<int,array<string,mixed>> */
    private function signals(int $userId): array
    {
        return $this->items(
            \Platform\Signals\Services\PersonSignalSummary::class,
            fn ($svc) => $svc->openForUser($userId),
        );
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

            return [
                'open_total' => $open,
                'by_channel' => $counts,
                // Rundumschlag für einen Agenten: alles Offene in einem Call erledigen.
                'action'     => $open > 0
                    ? ['tool' => 'inbox.items.triage.POST', 'args' => ['action' => 'done', 'scope' => 'all']]
                    : null,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Heutige Termine (user-connectors), knapp. */
    private function calendarToday(int $userId): ?array
    {
        $svcClass = \Platform\UserConnectors\Services\PersonCalendarService::class;
        if (! class_exists($svcClass)) {
            return null;
        }
        try {
            $data = resolve($svcClass)->agenda($userId, 1);
        } catch (\Throwable $e) {
            return null;
        }

        return ['today_count' => (int) ($data['today_count'] ?? 0)];
    }

    /** Anstehende Veranstaltungen (events) — Zähler + laufende/heutige knapp. */
    private function events(int $userId): ?array
    {
        $svcClass = \Platform\Events\Services\PersonEventSummary::class;
        if (! class_exists($svcClass)) {
            return null;
        }
        try {
            $data = resolve($svcClass)->openForUser($userId);
        } catch (\Throwable $e) {
            return null;
        }

        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $now = array_values(array_filter(
            $items,
            fn ($e) => ($e['is_today'] ?? false) || ($e['is_running'] ?? false)
        ));

        return [
            'total'         => (int) ($data['total'] ?? 0),
            'today'         => (int) ($data['today'] ?? 0),
            'next7'         => (int) ($data['next7'] ?? 0),
            'running_today' => array_map(fn ($e) => [
                'id'    => (int) ($e['id'] ?? 0),
                'title' => (string) ($e['title'] ?? 'Veranstaltung'),
                'when'  => $e['date_label'] ?? null,
                'url'   => $e['url'] ?? null,
            ], array_slice($now, 0, 5)),
        ];
    }

    /** Check-in: Streak + ob heute schon erledigt (Core). */
    private function checkin(int $userId): ?array
    {
        $class = \Platform\Core\Models\Checkin::class;
        if (! class_exists($class)) {
            return null;
        }
        try {
            $doneToday = $class::query()
                ->where('user_id', $userId)
                ->where('date', now()->toDateString())
                ->exists();

            return [
                'streak'      => (int) $class::currentStreak($userId),
                'done_today'  => $doneToday,
                'action'      => $doneToday ? null : ['tool' => 'core.checkins.POST', 'args' => (object) []],
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Guarded Items-Liste eines Person*Summary-Services: fehlt die Klasse oder bricht
     * der Aufruf, kommt [] zurück (ein Modul kippt nie den ganzen Tag).
     *
     * @return array<int,array<string,mixed>>
     */
    private function items(string $class, callable $call): array
    {
        if (! class_exists($class)) {
            return [];
        }
        try {
            $data = $call(resolve($class));
        } catch (\Throwable $e) {
            return [];
        }

        return is_array($data['items'] ?? null) ? $data['items'] : [];
    }

    private function headline(array $worklist, ?array $inbox, ?array $checkin): string
    {
        if (! empty($worklist)) {
            $top = $worklist[0];

            return 'Zuerst dran: ' . $top['title'] . ' (' . $top['why'] . ').';
        }
        if ($inbox && ($inbox['open_total'] ?? 0) > 0) {
            return 'Keine dringenden Aufgaben/Signale — ' . $inbox['open_total'] . ' Items im Eingang.';
        }
        if ($checkin && empty($checkin['done_today'])) {
            return 'Alles ruhig — noch kein Check-in heute.';
        }

        return 'Alles ruhig. Nichts Dringendes offen.';
    }

    public function getMetadata(): array
    {
        return [
            'category'      => 'query',
            'tags'          => ['home', 'day', 'worklist', 'priorität', 'aufgaben', 'signale', 'eingang', 'veranstaltungen'],
            'read_only'     => true,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level'    => 'safe',
            'idempotent'    => true,
            'output_schema' => [
                'type' => 'object',
                'properties' => [
                    'team_id'  => ['type' => ['integer', 'null']],
                    'focus'    => ['type' => ['object', 'null']],
                    'worklist' => ['type' => 'array'],
                    'inbox'    => ['type' => ['object', 'null']],
                    'calendar' => ['type' => ['object', 'null']],
                    'events'   => ['type' => ['object', 'null']],
                    'checkin'  => ['type' => ['object', 'null']],
                ],
            ],
        ];
    }
}
