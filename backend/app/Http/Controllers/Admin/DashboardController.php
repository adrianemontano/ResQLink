<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $volunteerQuery = User::query()->whereRelation('role', 'name', 'volunteer');

        $months = collect(range(5, 0))
            ->map(fn (int $monthsAgo): CarbonImmutable => CarbonImmutable::now()
                ->startOfMonth()
                ->subMonths($monthsAgo));
        $firstMonth = $months->first();
        $lastMonth = $months->last()->endOfMonth();
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', COALESCE(reported_at, created_at))"
            : "DATE_FORMAT(COALESCE(reported_at, created_at), '%Y-%m')";
        $monthlyCounts = Incident::query()
            ->where(function ($query) use ($firstMonth, $lastMonth): void {
                $query->whereBetween('reported_at', [$firstMonth, $lastMonth])
                    ->orWhere(function ($query) use ($firstMonth, $lastMonth): void {
                        $query->whereNull('reported_at')
                            ->whereBetween('created_at', [$firstMonth, $lastMonth]);
                    });
            })
            ->selectRaw("{$monthExpr} as month, COUNT(*) as total")
            ->groupBy('month')
            ->pluck('total', 'month');
        $incidentTrend = $months->map(fn (CarbonImmutable $month): array => [
            'label' => $month->format('M'),
            'total' => $monthlyCounts->get($month->format('Y-m'), 0),
        ]);

        $statusLabelExpression = "COALESCE(NULLIF(incident_statuses.name, ''), NULLIF(incidents.status, ''), ?)";
        $statusBreakdown = Incident::query()
            ->leftJoin('incident_statuses', 'incident_statuses.id', '=', 'incidents.status_id')
            ->selectRaw("{$statusLabelExpression} as label, COUNT(*) as total", ['Unassigned'])
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'value' => (int) $row->total,
            ])
            ->values();

        $categoryLabelExpression = "COALESCE(NULLIF(incident_categories.name, ''), NULLIF(incidents.category, ''), ?)";
        $categoryBreakdown = Incident::query()
            ->leftJoin('incident_categories', 'incident_categories.id', '=', 'incidents.category_id')
            ->selectRaw("{$categoryLabelExpression} as label, COUNT(*) as total", ['Other'])
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'value' => (int) $row->total,
            ])
            ->values();

        $severityLabelExpression = "COALESCE(NULLIF(severity_levels.name, ''), NULLIF(incidents.severity, ''), ?)";
        $severityBreakdown = Incident::query()
            ->leftJoin('severity_levels', 'severity_levels.id', '=', 'incidents.severity_id')
            ->selectRaw("{$severityLabelExpression} as label, COUNT(*) as total", ['Unspecified'])
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'value' => (int) $row->total,
            ])
            ->values();

        $recentIncidents = Incident::query()
            ->leftJoin('incident_categories', 'incident_categories.id', '=', 'incidents.category_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'incidents.barangay_id')
            ->leftJoin('severity_levels', 'severity_levels.id', '=', 'incidents.severity_id')
            ->leftJoin('incident_statuses', 'incident_statuses.id', '=', 'incidents.status_id')
            ->select('incidents.*')
            ->selectRaw("COALESCE(NULLIF(incident_categories.name, ''), NULLIF(incidents.category, '')) as category")
            ->selectRaw("COALESCE(NULLIF(barangays.name, ''), NULLIF(incidents.barangay, '')) as barangay")
            ->selectRaw("COALESCE(NULLIF(severity_levels.name, ''), NULLIF(incidents.severity, '')) as severity")
            ->selectRaw("COALESCE(NULLIF(incident_statuses.name, ''), NULLIF(incidents.status, '')) as status")
            ->orderByRaw('COALESCE(incidents.reported_at, incidents.created_at) DESC')
            ->limit(5)
            ->get();

        // Single query for all incident counts instead of 3 separate COUNT queries
        $completedStatusExpression = "COALESCE(NULLIF(incident_statuses.name, ''), NULLIF(incidents.status, ''), '')";
        $incidentCounts = Incident::query()
            ->leftJoin('incident_statuses', 'incident_statuses.id', '=', 'incidents.status_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw(
                "SUM(CASE WHEN {$completedStatusExpression} = ? THEN 1 ELSE 0 END) as completed",
                [Incident::STATUS_COMPLETED]
            )
            ->first();
        $totalIncidents = (int) $incidentCounts->total;
        $completedIncidents = (int) $incidentCounts->completed;
        $openIncidents = $totalIncidents - $completedIncidents;

        return view('admin.dashboard', [
            'totalVolunteers' => (clone $volunteerQuery)->count(),
            'verifiedVolunteers' => (clone $volunteerQuery)->whereHas('volunteerProfile', fn ($query) => $query->where('verification_status', 'verified'))->count(),
            'pendingVolunteerVerification' => (clone $volunteerQuery)->where(function ($query) {
                $query->whereDoesntHave('volunteerProfile')
                    ->orWhereHas('volunteerProfile', fn ($profileQuery) => $profileQuery->where('verification_status', '!=', 'verified'));
            })->count(),
            'totalDispatchers' => User::query()->whereRelation('role', 'name', 'dispatcher')->count(),
            'totalIncidents' => $totalIncidents,
            'openIncidents' => $openIncidents,
            'completedIncidents' => $completedIncidents,
            'statusBreakdown' => $statusBreakdown,
            'categoryBreakdown' => $categoryBreakdown,
            'severityBreakdown' => $severityBreakdown,
            'incidentTrend' => $incidentTrend,
            'trendMaximum' => max(1, $incidentTrend->max('total')),
            'trendTotal' => max(1, $incidentTrend->sum('total')),
            'recentIncidents' => $recentIncidents,
        ]);
    }
}
