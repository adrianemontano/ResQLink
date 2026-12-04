<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminIncidentReportCsvExporter;
use App\Services\AdminIncidentReportPdfExporter;
use App\Services\AdminIncidentReportService;
use App\Services\AdminIncidentReportXlsxExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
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
    private const REPORT_PERIODS = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
        'custom' => 'Custom',
    ];

    public function index(Request $request, AdminIncidentReportService $reports): View
    {
        [$reportType, $period, $startDate, $endDate, $filters, $perPage] = $this->selection($request, $reports);
        [$sortBy, $sortDirection] = $this->tableSorting($request);

        return view('admin.reports.index', [
            ...$reports->generate(
                $reportType,
                $period,
                $startDate,
                $endDate,
                $filters,
                $perPage,
                $sortBy,
                $sortDirection,
            ),
            'reportTypes' => self::REPORT_TYPES,
            'reportPeriods' => self::REPORT_PERIODS,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
        ]);
    }

    /** @return array{string, string} */
    private function tableSorting(Request $request): array
    {
        $validated = $request->validate([
            'sort' => ['nullable', 'string', Rule::in(['reported', 'category', 'status', 'severity'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);

        return [$validated['sort'] ?? 'reported', $validated['direction'] ?? 'desc'];
    }

    public function export(
        Request $request,
        AdminIncidentReportService $reports,
        AdminIncidentReportCsvExporter $csvExporter,
        AdminIncidentReportXlsxExporter $xlsxExporter,
        AdminIncidentReportPdfExporter $pdfExporter,
    ): Response {
        $export = $request->validate([
            'format' => ['nullable', 'string', Rule::in(['csv', 'xlsx', 'pdf'])],
        ]);
        [$reportType, $period, $startDate, $endDate, $filters] = $this->selection($request, $reports);
        $report = $reports->summarize($reportType, $period, $startDate, $endDate, $filters);
        $report['filterOptions'] = $reports->filterOptions();
        $incidents = $reports->incidentRows($startDate, $endDate, $filters);

        return match ($export['format'] ?? 'csv') {
            'xlsx' => $xlsxExporter->download($report, $incidents),
            'pdf' => $pdfExporter->download($report, $incidents),
            default => $csvExporter->download($report, $incidents),
        };
    }

    /**
     * @return array{string, string, CarbonImmutable, CarbonImmutable, array<string, mixed>, int}
     */
    private function selection(Request $request, AdminIncidentReportService $reports): array
    {
        $filterOptions = $reports->filterOptions();
        foreach (['category', 'status', 'severity', 'barangay', 'response_team'] as $filter) {
            $value = $request->input($filter);
            if (is_string($value)) {
                $request->merge([$filter => $value === '' ? [] : [$value]]);
            }
        }

        $validated = $request->validate([
            'report_type' => ['nullable', 'string', Rule::in(array_keys(self::REPORT_TYPES))],
            'period' => ['nullable', 'string', Rule::in(array_keys(self::REPORT_PERIODS))],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'category' => ['sometimes', 'array'],
            'category.*' => ['string', 'max:255', 'distinct', Rule::in(array_keys($filterOptions['category']))],
            'status' => ['sometimes', 'array'],
            'status.*' => ['string', 'max:255', 'distinct', Rule::in(array_keys($filterOptions['status']))],
            'severity' => ['sometimes', 'array'],
            'severity.*' => ['string', 'max:255', 'distinct', Rule::in(array_keys($filterOptions['severity']))],
            'barangay' => ['sometimes', 'array'],
            'barangay.*' => ['string', 'max:255', 'distinct', Rule::in(array_keys($filterOptions['barangay']))],
            'response_team' => ['sometimes', 'array'],
            'response_team.*' => ['integer', 'distinct', Rule::in(array_keys($filterOptions['response_team']))],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', Rule::in(['10', '25', '50'])],
        ]);

        $reportType = $validated['report_type'] ?? 'incident_summary';
        $period = $validated['period'] ?? 'daily';
        $timezone = AdminIncidentReportService::TIMEZONE;

        if (filled($validated['start_date'] ?? null) || filled($validated['end_date'] ?? null)) {
            $startValue = $validated['start_date'] ?? $validated['end_date'];
            $endValue = $validated['end_date'] ?? $validated['start_date'];
            $startDate = CarbonImmutable::createFromFormat('!Y-m-d', $startValue, $timezone);
            $endDate = CarbonImmutable::createFromFormat('!Y-m-d', $endValue, $timezone);
        } else {
            $dateValue = $validated['date'] ?? CarbonImmutable::now($timezone)->toDateString();
            $anchorDate = CarbonImmutable::createFromFormat('!Y-m-d', $dateValue, $timezone);
            [$startDate, $endDate] = $reports->presetDateRange($period, $anchorDate);
        }

        if ($startDate->gt($endDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        $filters = [];
        foreach (['category', 'status', 'severity', 'barangay', 'response_team'] as $filter) {
            $values = $validated[$filter] ?? [];
            if ($values !== []) {
                $filters[$filter] = array_values(array_unique(array_map('strval', $values)));
            }
        }
        $search = trim((string) ($validated['search'] ?? ''));
        if ($search !== '') {
            $filters['search'] = $search;
        }
        $perPage = (int) ($validated['per_page'] ?? 10);

        return [$reportType, $period, $startDate, $endDate, $filters, $perPage];
    }
}
