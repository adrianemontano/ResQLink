<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentHistory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AdminIncidentReportService
{
    public const TIMEZONE = 'Asia/Manila';

    public function __construct(private readonly AdminIncidentReportFilterService $reportFilters) {}

    /**
     * Build report totals and distributions for one Asia/Manila date window.
     *
     * @return array<string, mixed>
     */
    public function generate(
        string $reportType,
        string $period,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        array $filters = [],
        int $perPage = 10,
        string $sortBy = 'reported',
        string $sortDirection = 'desc',
    ): array {
        $report = $this->summarize($reportType, $period, $startDate, $endDate, $filters);
        $report['filterOptions'] = $this->filterOptions();
        $incidentRows = $this->incidentRows($startDate, $endDate, $filters);
        $this->orderIncidentRows($incidentRows, $sortBy, $sortDirection);
        $report['incidents'] = $incidentRows->paginate($perPage)->withQueryString();
        $report['perPage'] = $perPage;

        return $report;
    }

    private function orderIncidentRows(Builder $incidentRows, string $sortBy, string $sortDirection): void
    {
        $direction = $sortDirection === 'asc' ? 'asc' : 'desc';
        $columns = [
            'category' => 'incidents.category',
            'status' => 'incidents.status',
            'severity' => 'incidents.severity',
        ];

        if (isset($columns[$sortBy])) {
            $incidentRows->orderBy($columns[$sortBy], $direction);
        } else {
            $incidentRows->orderByRaw('COALESCE(incidents.reported_at, incidents.created_at) '.$direction);
        }

        $incidentRows->orderByDesc('incidents.id');
    }

    /**
     * Build report totals and distributions for one Asia/Manila date window.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function summarize(
        string $reportType,
        string $period,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        array $filters = [],
    ): array {
        [$from, $until] = $this->dateBounds($startDate, $endDate);
        $scope = $this->incidentScope($from, $until, $filters);
        $total = (clone $scope)->count();
        $byStatus = $this->distribution(clone $scope, 'status');
        $statusTotals = $byStatus->keyBy('label');
        $completed = (int) ($statusTotals->get(Incident::STATUS_COMPLETED)?->total ?? 0);
        $incidentCounts = [
            'total' => $total,
            'active' => max(0, $total - $completed),
            'received' => (int) ($statusTotals->get('Received')?->total ?? 0),
            'dispatched' => (int) ($statusTotals->get('Dispatched')?->total ?? 0),
            'completed' => $completed,
            // Existing admin record scope treats Completed incidents as archived history.
            'archived' => $completed,
        ];
        $teamDispatchesAvailable = Schema::hasTable('response_teams')
            && Schema::hasTable('incident_histories')
            && Schema::hasColumn('incident_histories', 'response_team_id');

        return [
            'reportType' => $reportType,
            'period' => $period,
            'date' => $startDate->toDateString(),
            'startDate' => $from,
            'endDate' => $until->subDay()->startOfDay(),
            'timezone' => self::TIMEZONE,
            'from' => $from,
            'until' => $until,
            'filters' => $filters,
            'totalIncidents' => $total,
            'incidentCounts' => $incidentCounts,
            'byCategory' => $this->distribution(clone $scope, 'category'),
            'byBarangay' => $this->distribution(clone $scope, 'barangay'),
            'byStatus' => $byStatus,
            'bySeverity' => $this->distribution(clone $scope, 'severity'),
            'byTeam' => $teamDispatchesAvailable
                ? $this->teamDispatches($from, $until, clone $scope, $filters)
                : collect(),
            'teamDispatchesAvailable' => $teamDispatchesAvailable,
            'responseMetrics' => $this->responseMetrics(clone $scope),
            'daysWithIncidents' => $this->daysWithIncidents(clone $scope),
            'byFrequency' => $this->frequency(clone $scope, $from, $until, $period),
            'hasIncidents' => $total > 0,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function presetDateRange(string $period, CarbonImmutable $date): array
    {
        $date = $date->setTimezone(self::TIMEZONE);
        $start = match ($period) {
            'weekly' => $date->startOfWeek(CarbonInterface::MONDAY)->startOfDay(),
            'monthly' => $date->startOfMonth()->startOfDay(),
            'quarterly' => $date->startOfQuarter()->startOfDay(),
            'yearly' => $date->startOfYear()->startOfDay(),
            default => $date->startOfDay(),
        };
        $end = match ($period) {
            'weekly' => $start->addWeek()->subDay(),
            'monthly' => $start->addMonth()->subDay(),
            'quarterly' => $start->addQuarter()->subDay(),
            'yearly' => $start->addYear()->subDay(),
            default => $start,
        };

        return [$start, $end->startOfDay()];
    }

    /**
     * Return matching incident records for the selected report window.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Incident>
     */
    public function incidentRows(
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        array $filters = [],
    ): Builder {
        [$from, $until] = $this->dateBounds($startDate, $endDate);

        return $this->incidentScope($from, $until, $filters)->with(['reporter', 'volunteer', 'dispatchedTeam']);
    }

    /** @return array<string, array<string, string>> */
    public function filterOptions(): array
    {
        return $this->reportFilters->options();
    }

    /**
     * @return Collection<int, object{label: string, total: int}>
     */
    private function teamDispatches(
        CarbonImmutable $from,
        CarbonImmutable $until,
        Builder $incidentScope,
        array $filters,
    ): Collection
    {
        $query = IncidentHistory::query()
            ->join('incidents', 'incidents.id', '=', 'incident_histories.incident_id')
            ->join('response_teams', 'response_teams.id', '=', 'incident_histories.response_team_id')
            ->where('incident_histories.changed_at', '>=', $from->format('Y-m-d H:i:s'))
            ->where('incident_histories.changed_at', '<', $until->format('Y-m-d H:i:s'))
            ->whereIn('incident_histories.incident_id', (clone $incidentScope)->select('incidents.id'));
        $teamIds = (array) ($filters['response_team'] ?? []);
        if ($teamIds !== []) {
            $query->whereIn('incident_histories.response_team_id', $teamIds);
        }

        return $query
            ->selectRaw('response_teams.name as label, COUNT(*) as total')
            ->groupBy('response_teams.name')
            ->orderByDesc('total')
            ->orderBy('response_teams.name')
            ->get();
    }

    /**
     * @return array{avgReceiveMinutes: ?int, avgDispatchMinutes: ?int, avgCompleteMinutes: ?int}
     */
    private function responseMetrics(Builder $scope): array
    {
        $rows = $scope
            ->get(['reported_at', 'created_at', 'received_at', 'dispatched_at', 'completed_at']);

        $receiveDiffs = [];
        $dispatchDiffs = [];
        $completeDiffs = [];

        foreach ($rows as $incident) {
            $reported = $incident->reported_at ?? $incident->created_at;
            if (! $reported) {
                continue;
            }
            if ($incident->received_at && $incident->received_at->gte($reported)) {
                $receiveDiffs[] = $reported->diffInMinutes($incident->received_at);
            }
            if ($incident->dispatched_at && $incident->dispatched_at->gte($reported)) {
                $dispatchDiffs[] = $reported->diffInMinutes($incident->dispatched_at);
            }
            if ($incident->completed_at && $incident->completed_at->gte($reported)) {
                $completeDiffs[] = $reported->diffInMinutes($incident->completed_at);
            }
        }

        return [
            'avgReceiveMinutes' => count($receiveDiffs) > 0 ? (int) round(array_sum($receiveDiffs) / count($receiveDiffs)) : null,
            'avgDispatchMinutes' => count($dispatchDiffs) > 0 ? (int) round(array_sum($dispatchDiffs) / count($dispatchDiffs)) : null,
            'avgCompleteMinutes' => count($completeDiffs) > 0 ? (int) round(array_sum($completeDiffs) / count($completeDiffs)) : null,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function dateBounds(CarbonImmutable $startDate, CarbonImmutable $endDate): array
    {
        $from = $startDate->setTimezone(self::TIMEZONE)->startOfDay();
        $until = $endDate->setTimezone(self::TIMEZONE)->startOfDay()->addDay();

        return [$from, $until];
    }

    private function incidentScope(CarbonImmutable $from, CarbonImmutable $until, array $filters = []): Builder
    {
        $query = Incident::query()
            ->whereRaw('COALESCE(incidents.reported_at, incidents.created_at) >= ?', [$from->format('Y-m-d H:i:s')])
            ->whereRaw('COALESCE(incidents.reported_at, incidents.created_at) < ?', [$until->format('Y-m-d H:i:s')]);
        $this->reportFilters->apply($query, $filters);

        return $query;
    }

    /**
     * @return Collection<int, object{label: string, total: int}>
     */
    private function distribution(Builder $scope, string $column): Collection
    {
        return $scope
            ->selectRaw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
    }

    /** @return int */
    private function daysWithIncidents(Builder $scope): int
    {
        return $scope
            ->selectRaw('DATE(COALESCE(reported_at, created_at)) as incident_date')
            ->distinct()
            ->get()
            ->count();
    }

    /**
     * Return every period bucket in the selected window, including zero totals.
     *
     * @return list<array{date: string, total: int}>
     */
    private function frequency(Builder $scope, CarbonImmutable $from, CarbonImmutable $until, string $period): array
    {
        $bucketPeriod = in_array($period, ['quarterly', 'yearly'], true) ? 'monthly' : 'daily';
        $dailyCounts = $scope
            ->selectRaw('DATE(COALESCE(reported_at, created_at)) as report_date, COUNT(*) as total')
            ->groupByRaw('DATE(COALESCE(reported_at, created_at))')
            ->pluck('total', 'report_date');
        $bucketCounts = [];

        for ($bucket = $this->bucketStart($from, $bucketPeriod); $bucket->lt($until); $bucket = $this->nextBucket($bucket, $bucketPeriod)) {
            $bucketCounts[$bucket->toDateString()] = 0;
        }

        foreach ($dailyCounts as $date => $total) {
            $day = CarbonImmutable::parse((string) $date, self::TIMEZONE);
            $key = $this->bucketStart($day, $bucketPeriod)->toDateString();
            if (array_key_exists($key, $bucketCounts)) {
                $bucketCounts[$key] += (int) $total;
            }
        }

        $frequency = [];
        foreach ($bucketCounts as $date => $total) {
            $frequency[] = ['date' => $date, 'total' => $total];
        }

        return $frequency;
    }

    private function bucketStart(CarbonImmutable $date, string $period): CarbonImmutable
    {
        return $period === 'monthly' ? $date->startOfMonth()->startOfDay() : $date->startOfDay();
    }

    private function nextBucket(CarbonImmutable $date, string $period): CarbonImmutable
    {
        return $period === 'monthly' ? $date->addMonth() : $date->addDay();
    }
}
