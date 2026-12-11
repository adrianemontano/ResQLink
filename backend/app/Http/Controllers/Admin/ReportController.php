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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /** @var array<string, string> */
    private const REPORT_TYPES = [
        'daily' => 'Daily Incident Report',
        'weekly' => 'Weekly Incident Report',
        'monthly' => 'Monthly Incident Report',
    ];

    public function index(Request $request, AdminIncidentReportService $reports): View
    {
        [$reportType, $startDate, $endDate, $filters, $perPage] = $this->selection($request, $reports);

        return view('admin.reports.index', [
            ...$reports->generate(
                $reportType,
                $reportType,
                $startDate,
                $endDate,
                $filters,
                $perPage,
            ),
            'reportTypes' => self::REPORT_TYPES,
        ]);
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
        [$reportType, $startDate, $endDate, $filters] = $this->selection($request, $reports);
        $report = $reports->summarize($reportType, $reportType, $startDate, $endDate, $filters);
        $report['filterOptions'] = $reports->filterOptions();
        $incidents = $reports->incidentRows($startDate, $endDate, $filters);

        return match ($export['format'] ?? 'csv') {
            'xlsx' => $xlsxExporter->download($report, $incidents),
            'pdf' => $pdfExporter->download($report, $incidents),
            default => $csvExporter->download($report, $incidents),
        };
    }

    /**
     * @return array{string, CarbonImmutable, CarbonImmutable, array<string, mixed>, int}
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

        $reportType = $validated['report_type'] ?? 'daily';
        $timezone = AdminIncidentReportService::TIMEZONE;

        $dateValue = $validated['date'] ?? CarbonImmutable::now($timezone)->toDateString();
        $anchorDate = CarbonImmutable::createFromFormat('!Y-m-d', $dateValue, $timezone);
        [$startDate, $endDate] = $reports->presetDateRange($reportType, $anchorDate);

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

        return [$reportType, $startDate, $endDate, $filters, $perPage];
    }
}
