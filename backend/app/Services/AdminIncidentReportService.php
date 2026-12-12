<?php

namespace App\Services;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
    ): array {
        $report = $this->summarize($reportType, $period, $startDate, $endDate, $filters);
        $report['filterOptions'] = $this->filterOptions();
        $incidentRows = $this->incidentRows($startDate, $endDate, $filters);
        $report['incidents'] = $incidentRows->latest('id')->paginate($perPage)->withQueryString();
        $report['perPage'] = $perPage;

        return $report;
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
        ];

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
            default => $date->startOfDay(),
        };
        $end = match ($period) {
            'weekly' => $start->addWeek()->subDay(),
            'monthly' => $start->addMonth()->subDay(),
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

    /**
     * Return every period bucket in the selected window, including zero totals.
     *
     * @return list<array{date: string, total: int}>
     */
    private function frequency(Builder $scope, CarbonImmutable $from, CarbonImmutable $until, string $period): array
    {
        $bucketPeriod = in_array($period, ['monthly'], true) ? 'monthly' : 'daily';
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

