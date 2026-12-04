<?php

namespace App\Services;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AdminIncidentReportExportFormatter
{
    /** @var array<string, string> */
    private const REPORT_TYPES = [
        'incident_summary' => 'Incident Summary',
        'incident_details' => 'Incident Details',
        'dispatch_performance' => 'Dispatch Performance',
        'response_time_analysis' => 'Response Time Analysis',
        'incident_trends' => 'Incident Trends',
    ];

    /** @var array<string, string> */
    private const FILTER_LABELS = [
        'category' => 'Incident Category',
        'status' => 'Incident Status',
        'severity' => 'Severity',
        'barangay' => 'Barangay',
        'response_team' => 'Response Team',
        'search' => 'Incident ID or keyword search',
    ];

    public function reportTitle(string $reportType): string
    {
        return self::REPORT_TYPES[$reportType] ?? self::REPORT_TYPES['incident_summary'];
    }

    public function periodLabel(string $period): string
    {
        return ucfirst($period);
    }

    /** @param array<string, mixed> $report
     *  @return list<array{label: string, value: string}>
     */
    public function filters(array $report): array
    {
        $filters = [];
        foreach ((array) ($report['filters'] ?? []) as $key => $selected) {
            if ($key === 'search') {
                $value = trim((string) $selected);
                if ($value !== '') {
                    $filters[] = ['label' => self::FILTER_LABELS[$key], 'value' => $value];
                }
                continue;
            }

            $values = array_values(array_filter((array) $selected, fn ($value) => filled($value)));
            if ($values === []) {
                continue;
            }

            $options = (array) (($report['filterOptions'] ?? [])[$key] ?? []);
            $labels = array_map(fn ($value) => (string) ($options[(string) $value] ?? $value), $values);
            $filters[] = [
                'label' => self::FILTER_LABELS[$key] ?? ucfirst((string) $key),
                'value' => implode(', ', $labels),
            ];
        }

        return $filters;
    }

    /** @return array{id: string, dateReported: ?CarbonImmutable, reporter: string, category: string, persons: int|float|string, barangay: string, status: string, severity: string} */
    public function incidentRecord(Incident $incident): array
    {
        $reportedAt = $incident->reported_at ?? $incident->created_at;
        $reportedAt = $reportedAt instanceof CarbonInterface
            ? CarbonImmutable::instance($reportedAt)->setTimezone(AdminIncidentReportService::TIMEZONE)
            : null;
        $persons = $incident->affected_population ?? $incident->persons_count ?? '';

        return [
            'id' => 'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT),
            'dateReported' => $reportedAt,
            'reporter' => (string) ($incident->reporter?->name ?? $incident->volunteer?->name ?? ''),
            'category' => (string) ($incident->category ?? ''),
            'persons' => is_numeric($persons) ? (0 + $persons) : (string) $persons,
            'barangay' => (string) ($incident->barangay ?? ''),
            'status' => (string) ($incident->status ?? ''),
            'severity' => (string) ($incident->severity ?? ''),
        ];
    }

    /** @param array<string, mixed> $report */
    public function filename(array $report, string $extension): string
    {
        return sprintf(
            'resqlink-system-report-%s-%s-to-%s.%s',
            (string) ($report['reportType'] ?? 'incident_summary'),
            $report['startDate']->toDateString(),
            $report['endDate']->toDateString(),
            $extension,
        );
    }

    public function generatedAt(): CarbonImmutable
    {
        return CarbonImmutable::now(AdminIncidentReportService::TIMEZONE);
    }
}
