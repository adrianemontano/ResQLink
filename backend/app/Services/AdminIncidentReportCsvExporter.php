<?php

namespace App\Services;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminIncidentReportCsvExporter
{
    /** @param array<string, mixed> $report
     *  @param Builder<Incident> $incidents
     */
    public function download(array $report, Builder $incidents): StreamedResponse
    {
        $filename = sprintf(
            'resqlink-system-report-%s-%s-to-%s.csv',
            $report['reportType'],
            $report['startDate']->toDateString(),
            $report['endDate']->toDateString(),
        );

        return response()->streamDownload(function () use ($report, $incidents): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            $this->writeSummary($stream, $report);
            $this->writeIncidentRows($stream, $incidents);
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param resource $stream
     *  @param array<string, mixed> $report
     */
    private function writeSummary($stream, array $report): void
    {
        $this->writeRow($stream, ['ResQLink System Report']);
        $this->writeRow($stream, ['Report type', $this->reportTypeLabel($report['reportType'])]);
        $this->writeRow($stream, ['Reporting period', ucfirst($report['period'])]);
        $this->writeRow($stream, ['Start date', $report['startDate']->toDateString()]);
        $this->writeRow($stream, ['End date', $report['endDate']->toDateString()]);
        $this->writeRow($stream, [
            'Report window',
            $report['from']->format('Y-m-d H:i').' to '.$report['until']->format('Y-m-d H:i'),
            $report['timezone'],
        ]);

        foreach ($report['filters'] as $filter => $value) {
            $values = array_values(array_filter((array) $value, fn ($item) => filled($item)));
            if ($values === []) {
                continue;
            }
            $options = $report['filterOptions'][$filter] ?? [];
            $labels = array_map(fn ($item) => $options[(string) $item] ?? $item, $values);
            $label = match ($filter) {
                'category' => 'Incident Category',
                'status' => 'Incident Status',
                'severity' => 'Severity',
                'barangay' => 'Barangay',
                'response_team' => 'Response Team',
                'search' => 'Incident ID or keyword search',
                default => ucfirst($filter),
            };
            $this->writeRow($stream, [$label.' filter', implode(', ', $labels)]);
        }

        $this->writeRow($stream, []);
        $this->writeRow($stream, ['Summary']);
        $this->writeRow($stream, ['Total incidents', $report['incidentCounts']['total']]);
        $this->writeRow($stream, ['Active incidents', $report['incidentCounts']['active']]);
        $this->writeRow($stream, ['Received incidents', $report['incidentCounts']['received']]);
        $this->writeRow($stream, ['Dispatched incidents', $report['incidentCounts']['dispatched']]);
        $this->writeRow($stream, ['Completed incidents', $report['incidentCounts']['completed']]);
        $this->writeRow($stream, ['Archived incidents', $report['incidentCounts']['archived']]);
        $this->writeRow($stream, ['Days with incidents', $report['daysWithIncidents']]);
        $this->writeRow($stream, ['Average time to receive (minutes)', $report['responseMetrics']['avgReceiveMinutes'] ?? 'N/A']);
        $this->writeRow($stream, ['Average time to dispatch (minutes)', $report['responseMetrics']['avgDispatchMinutes'] ?? 'N/A']);
        $this->writeRow($stream, ['Average time to complete (minutes)', $report['responseMetrics']['avgCompleteMinutes'] ?? 'N/A']);

        foreach ([
            'Incidents by category' => $report['byCategory'],
            'Incidents by status' => $report['byStatus'],
            'Incidents by severity' => $report['bySeverity'],
            'Incidents by barangay' => $report['byBarangay'],
            'Dispatches by response team' => $report['byTeam'],
        ] as $heading => $rows) {
            $this->writeRow($stream, []);
            $this->writeRow($stream, [$heading]);
            $this->writeRow($stream, ['Name', 'Total']);
            foreach ($rows as $row) {
                $this->writeRow($stream, [$row->label, $row->total]);
            }
        }

        $this->writeRow($stream, []);
        $this->writeRow($stream, ['Incident frequency by '.$this->frequencyUnit($report['period'])]);
        $this->writeRow($stream, ['Period', 'Total']);
        foreach ($report['byFrequency'] as $row) {
            $this->writeRow($stream, [$this->frequencyLabel($row['date'], $report['period']), $row['total']]);
        }
    }

    /** @param resource $stream
     *  @param Builder<Incident> $incidents
     */
    private function writeIncidentRows($stream, Builder $incidents): void
    {
        $this->writeRow($stream, []);
        $this->writeRow($stream, ['Incident Details']);
        $this->writeRow($stream, [
            'Incident ID', 'Reported at', 'Reporter', 'Category', 'Affected persons',
            'Barangay', 'Status', 'Severity', 'Nearest landmark', 'Received at',
            'Dispatched at', 'Completed at', 'Dispatched team',
        ]);

        $incidents->chunkById(500, function ($batch) use ($stream): void {
            foreach ($batch as $incident) {
                $reportedAt = $incident->reported_at ?? $incident->created_at;
                $this->writeRow($stream, [
                    'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT),
                    $reportedAt?->timezone(AdminIncidentReportService::TIMEZONE)->format('Y-m-d H:i:s') ?? '',
                    $incident->reporter?->name ?? $incident->volunteer?->name ?? '',
                    $incident->category ?? '',
                    $incident->affected_population ?? $incident->persons_count ?? '',
                    $incident->barangay ?? '',
                    $incident->status ?? '',
                    $incident->severity ?? '',
                    $incident->nearest_landmark ?? $incident->landmark ?? '',
                    $incident->received_at?->timezone(AdminIncidentReportService::TIMEZONE)->format('Y-m-d H:i:s') ?? '',
                    $incident->dispatched_at?->timezone(AdminIncidentReportService::TIMEZONE)->format('Y-m-d H:i:s') ?? '',
                    $incident->completed_at?->timezone(AdminIncidentReportService::TIMEZONE)->format('Y-m-d H:i:s') ?? '',
                    $incident->dispatchedTeam?->name ?? '',
                ]);
            }
        }, 'incidents.id', 'id');
    }

    /** @param resource $stream
     *  @param list<mixed> $values
     */
    private function writeRow($stream, array $values): void
    {
        fputcsv($stream, array_map($this->safeCell(...), $values), ',', '"', '\\');
    }

    private function safeCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }

    private function reportTypeLabel(string $reportType): string
    {
        return match ($reportType) {
            'incident_details' => 'Incident Details',
            'dispatch_performance' => 'Dispatch Performance',
            'response_time_analysis' => 'Response Time Analysis',
            'incident_trends' => 'Incident Trends',
            default => 'Incident Summary',
        };
    }

    private function frequencyLabel(string $date, string $period): string
    {
        $bucket = CarbonImmutable::parse($date, AdminIncidentReportService::TIMEZONE);

        return in_array($period, ['quarterly', 'yearly'], true) ? $bucket->format('M Y') : $date;
    }

    private function frequencyUnit(string $period): string
    {
        return match ($period) {
            'quarterly', 'yearly' => 'month',
            default => 'day',
        };
    }
}
