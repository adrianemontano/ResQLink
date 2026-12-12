<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentStatus;
use App\Models\ResponseTeam;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminIncidentReportFilterService;
use App\Services\AdminIncidentReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminRecordsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_places_reports_between_incidents_and_management(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertOk();
        $html = $response->getContent() ?? '';
        $incidentsStart = strpos($html, '<span class="admin-module-title">Incidents</span>');
        $incidentsEnd = $incidentsStart === false ? false : strpos($html, '</details>', $incidentsStart);
        $reportsTitle = strpos($html, '<span class="admin-module-title">Reports</span>');
        $reportsLink = strpos($html, 'href="'.route('admin.reports.index').'"');
        $management = strpos($html, '<span class="admin-module-title">Management</span>');

        $this->assertNotFalse($incidentsEnd);
        $this->assertNotFalse($incidentsStart);
        $this->assertNotFalse($reportsTitle);
        $this->assertNotFalse($reportsLink);
        $this->assertNotFalse($management);
        $this->assertTrue($incidentsEnd < $reportsLink && $reportsLink < $management);
        $reportsLinkStart = strrpos(substr($html, 0, $reportsTitle), '<a');
        $reportsLinkEnd = $reportsLinkStart === false ? false : strpos($html, '>', $reportsLinkStart);
        $this->assertNotFalse($reportsLinkEnd);
        $reportsLinkMarkup = substr($html, $reportsLinkStart, $reportsLinkEnd - $reportsLinkStart + 1);
        $this->assertStringContainsString('admin-module-link active', $reportsLinkMarkup);
        $this->assertStringContainsString('aria-current="page"', $reportsLinkMarkup);
    }

    public function test_admin_can_search_incident_fields_and_reporter_identity(): void
    {
        $admin = $this->admin();
        $reporter = $this->userWithRole('volunteer', [
            'name' => 'Morgan Bay',
            'first_name' => 'Morgan',
            'last_name' => 'Bay',
        ]);
        $incident = Incident::factory()->create([
            'reported_by' => null,
            'volunteer_id' => $reporter->id,
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'nearest_landmark' => 'North Clinic',
            'notes' => 'River level rising',
            'severity' => 'Critical',
            'affected_population' => 42,
            'persons_count' => 42,
            'latitude' => 10.3157,
            'longitude' => 123.8854,
            'impact_radius' => 300,
            'reported_at' => '2026-08-10 14:25:00',
        ]);
        $this->actingAs($admin);

        foreach ([
            'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT),
            'Morgan Bay',
            'North Clinic',
            'River level',
            'Critical',
            '42',
            '10.3157',
            '123.8854',
            '300',
            '2026-08-10',
        ] as $search) {
            $this->get(route('admin.incidents.index', ['search' => $search]))
                ->assertOk()
                ->assertSee('data-row-url="'.route('admin.incidents.show', $incident).'"', false)
                ->assertSee('INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT));
        }
    }

    public function test_admin_can_submit_an_incident_report_as_the_recorded_reporter(): void
    {
        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.incidents.create'))
            ->assertOk()
            ->assertSee('Your admin account will be recorded as the reporter.')
            ->assertSee(route('admin.incidents.store'), false);

        $response = $this->actingAs($admin)->post(route('admin.incidents.store'), [
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'nearest_landmark' => 'Barangay Hall',
            'affected_population' => 25,
            'latitude' => 10.3302,
            'longitude' => 123.8988,
            'impact_radius' => 300,
            'notes' => 'Water is rising.',
        ]);

        $incident = Incident::query()->firstOrFail();
        $response->assertRedirect(route('admin.incidents.show', $incident))
            ->assertSessionHas('status', 'Incident report created successfully.');

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'reported_by' => $admin->id,
            'volunteer_id' => null,
            'status' => 'Reported',
        ]);
        $this->assertDatabaseHas('incident_histories', [
            'incident_id' => $incident->id,
            'changed_by' => $admin->id,
            'notes' => 'Incident report recorded by Admin.',
        ]);
    }

    public function test_admin_can_filter_incident_records_by_category_and_status(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['category' => 'Flood', 'barangay' => 'Lahug', 'status' => 'Reported']);
        Incident::factory()->create(['category' => 'Fire', 'barangay' => 'Mabolo', 'status' => 'Completed']);

        $this->actingAs($admin)->get(route('admin.incidents.index', [
            'category' => 'Flood',
            'status' => 'Reported',
        ]))->assertOk()->assertSee('Lahug')->assertDontSee('Mabolo');
    }

    public function test_admin_search_matches_nearest_landmark_field(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['nearest_landmark' => 'Capitol Fountain', 'barangay' => 'Capitol Site']);
        Incident::factory()->create(['nearest_landmark' => 'Pier Landing', 'barangay' => 'Mabolo']);

        $this->actingAs($admin)->get(route('admin.incidents.index', ['search' => 'Capitol Fountain']))
            ->assertOk()
            ->assertSee('Capitol Fountain')
            ->assertDontSee('Pier Landing');
    }

    public function test_admin_can_view_archived_completed_records(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['status' => 'Reported', 'barangay' => 'Active Area']);
        Incident::factory()->create(['status' => 'Completed', 'barangay' => 'Closed Area']);

        $this->actingAs($admin)->get(route('admin.incidents.index', ['scope' => 'archived']))
            ->assertOk()
            ->assertSee('Closed Area')
            ->assertDontSee('Active Area');
    }

    public function test_admin_active_scope_excludes_archived_records(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['status' => 'Reported', 'barangay' => 'Active Area']);
        Incident::factory()->create(['status' => 'Completed', 'barangay' => 'Closed Area']);

        $this->actingAs($admin)->get(route('admin.incidents.index', ['scope' => 'active']))
            ->assertOk()
            ->assertSee('Active Area')
            ->assertDontSee('Closed Area');
    }

    public function test_record_scope_counts_are_exposed_for_the_switcher(): void
    {
        $admin = $this->admin();
        Incident::factory()->count(2)->create(['status' => 'Reported']);
        Incident::factory()->count(3)->create(['status' => 'Completed']);

        $this->actingAs($admin)->get(route('admin.incidents.index'))
            ->assertOk()
            ->assertSee('Archived / Historical');
        $this->assertSame(
            ['all' => 5, 'active' => 2, 'archived' => 3],
            $this->get(route('admin.incidents.index'))->viewData('recordCounts'),
        );
    }

    public function test_admin_incident_search_paginates_and_preserves_query_filters(): void
    {
        $admin = $this->admin();
        Incident::factory()->count(16)->create(['category' => 'Flood', 'barangay' => 'Lahug']);

        $response = $this->actingAs($admin)->get(route('admin.incidents.index', [
            'category' => 'Flood',
            'search' => 'Lahug',
            'page' => 2,
        ]));

        $response->assertOk();
        $this->assertSame(16, $response->viewData('incidents')->total());
        $this->assertSame(6, $response->viewData('incidents')->count());
        $response->assertSee('category=Flood', false)->assertSee('search=Lahug', false);
    }

    public function test_admin_can_view_completed_incident_and_read_only_status_history(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = $this->admin();
        $dispatcher = $this->userWithRole('dispatcher', ['name' => 'Dispatch User']);
        $incident = Incident::factory()->create([
            'status' => 'Completed',
            'reported_at' => '2020-01-02 10:00:00',
        ]);
        $incident->history()->create([
            'status_id' => IncidentStatus::where('name', 'Received')->value('id'),
            'changed_by' => $dispatcher->id,
            'notes' => 'Reviewed by dispatcher',
            'changed_at' => '2020-01-02 11:00:00',
        ]);

        $this->actingAs($admin)->get(route('admin.incidents.index'))
            ->assertOk()
            ->assertSee('INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT))
            ->assertSee('Completed');

        $this->actingAs($admin)->get(route('admin.incidents.show', $incident))
            ->assertOk()
            ->assertSee('Archived / Historical')
            ->assertSee('Completed')
            ->assertSee('Received')
            ->assertSee('Dispatch User')
            ->assertSee('Reviewed by dispatcher')
            ->assertSee('Read-only administrative incident record.')
            ->assertDontSee('Update status')
            ->assertDontSee('Update Status');
    }

    public function test_admin_can_report_daily_totals_and_distributions_from_persisted_incidents(): void
    {
        $admin = $this->admin();
        Incident::factory()->create([
            'reported_at' => '2026-08-10 00:00:00',
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'status' => 'Reported',
        ]);
        Incident::factory()->create([
            'reported_at' => '2026-08-10 23:59:59',
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'status' => 'Received',
        ]);
        Incident::factory()->create([
            'reported_at' => '2026-08-10 12:00:00',
            'category' => 'Earthquake',
            'barangay' => 'Mabolo',
            'status' => 'Completed',
        ]);
        Incident::factory()->create([
            'reported_at' => '2026-08-11 00:00:00',
            'category' => 'Fire',
            'barangay' => 'Mabolo',
            'status' => 'Completed',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'report_type' => 'daily',
            'date' => '2026-08-10',
        ]));

        $response->assertOk()
            ->assertSee('2026-08-10 00:00')
            ->assertSee('2026-08-11 00:00')
            ->assertSee('Asia/Manila.');
        $this->assertSame(3, $response->viewData('totalIncidents'));
        $this->assertSame(2, $response->viewData('byCategory')->first()->total);
        $this->assertSame('Lahug', $response->viewData('byBarangay')->first()->label);
        $this->assertCount(1, $response->viewData('byStatus')->where('label', 'Reported'));
        $this->assertCount(1, $response->viewData('byStatus')->where('label', 'Completed'));
        $this->assertSame([['date' => '2026-08-10', 'total' => 3]], $response->viewData('byFrequency'));
    }

    public function test_distribution_groups_incidents_by_label_and_total(): void
    {
        $this->admin();
        Incident::factory()->create(['reported_at' => '2026-08-10 10:00:00', 'category' => 'Flood', 'barangay' => 'Lahug', 'status' => 'Reported']);
        Incident::factory()->create(['reported_at' => '2026-08-10 11:00:00', 'category' => 'Flood', 'barangay' => 'Lahug', 'status' => 'Completed']);
        Incident::factory()->create(['reported_at' => '2026-08-10 12:00:00', 'category' => 'Earthquake', 'barangay' => 'Mabolo', 'status' => 'Completed']);

        $service = new AdminIncidentReportService(new AdminIncidentReportFilterService());
        $report = $service->summarize(
            'daily', 'daily',
            CarbonImmutable::parse('2026-08-10', 'Asia/Manila'),
            CarbonImmutable::parse('2026-08-10', 'Asia/Manila'),
        );

        $this->assertSame(3, $report['totalIncidents']);

        foreach ([
            'byCategory' => ['Flood' => 2, 'Earthquake' => 1],
            'byBarangay' => ['Lahug' => 2, 'Mabolo' => 1],
            'byStatus' => ['Completed' => 2, 'Reported' => 1],
        ] as $key => $expected) {
            $actual = [];
            foreach ($report[$key] as $row) {
                $actual[$row->label] = (int) $row->total;
            }
            $this->assertSame($expected, $actual, $key);
        }
    }

    public function test_weekly_report_uses_monday_to_monday_exclusive_boundaries(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['reported_at' => '2026-08-09 23:59:59']);
        Incident::factory()->create(['reported_at' => '2026-08-10 00:00:00']);
        Incident::factory()->create(['reported_at' => '2026-08-16 23:59:59']);
        Incident::factory()->create(['reported_at' => '2026-08-17 00:00:00']);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'report_type' => 'weekly',
            'date' => '2026-08-12',
        ]));

        $response->assertOk()->assertSee('Asia/Manila.');
        $this->assertSame(2, $response->viewData('totalIncidents'));
        $this->assertCount(7, $response->viewData('byFrequency'));
    }

    public function test_report_shows_status_and_frequency_totals_for_selected_period(): void
    {
        $this->actingAs($this->admin())->get(route('admin.reports.index', [
            'report_type' => 'daily', 'date' => '2026-08-10',
        ]))->assertOk()
            ->assertSee('Total Incidents')
            ->assertSee('Active Incidents')
            ->assertSee('Received Incidents')
            ->assertSee('Dispatched Incidents')
            ->assertSee('Completed Incidents');
    }

    public function test_monthly_report_includes_full_month_and_excludes_neighboring_dates(): void
    {
        $admin = $this->admin();
        Incident::factory()->create(['reported_at' => '2026-07-31 23:59:59']);
        Incident::factory()->create(['reported_at' => '2026-08-01 00:00:00']);
        Incident::factory()->create(['reported_at' => '2026-08-31 23:59:59']);
        Incident::factory()->create(['reported_at' => '2026-09-01 00:00:00']);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'report_type' => 'monthly',
            'date' => '2026-08-01',
        ]));

        $response->assertOk()
            ->assertSee('2026-08-01 00:00')
            ->assertSee('2026-09-01 00:00')
            ->assertSee('Asia/Manila.');
        $this->assertSame(2, $response->viewData('totalIncidents'));
        $this->assertCount(31, $response->viewData('byFrequency'));
    }

    public function test_legacy_incidents_without_reported_at_use_creation_time_in_reports(): void
    {
        $admin = $this->admin();
        $incident = Incident::factory()->create(['created_at' => '2026-08-10 12:00:00']);
        DB::table('incidents')->where('id', $incident->id)->update(['reported_at' => null]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'report_type' => 'daily',
            'date' => '2026-08-10',
        ]));

        $this->assertSame(1, $response->viewData('totalIncidents'));
    }

    public function test_empty_report_period_returns_zeroes_and_an_explicit_empty_state(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.reports.index', [
            'report_type' => 'monthly',
            'date' => '2030-01-01',
        ]));

        $response->assertOk()
            ->assertSee('0')
            ->assertSee('No incident data in this period. All totals are zero.')
            ->assertSee('data-chart-type="line"', false)
            ->assertSee('No incidents for the selected report filters.');
        $this->assertSame(0, $response->viewData('totalIncidents'));
        $this->assertFalse($response->viewData('hasIncidents'));
        $this->assertCount(31, $response->viewData('byFrequency'));
        $this->assertSame(0, $response->viewData('byFrequency')[30]['total']);
    }

    public function test_report_charts_use_persisted_data_and_all_selected_filters(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = $this->admin();
        $teams = ResponseTeam::query()->orderBy('id')->take(2)->get();
        $this->assertCount(2, $teams);
        $dispatchedStatusId = IncidentStatus::query()->where('name', 'Dispatched')->value('id');
        $this->assertNotNull($dispatchedStatusId);

        $floodIncident = Incident::factory()->create([
            'reported_at' => '2026-08-10 10:00:00',
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'status' => 'Dispatched',
            'severity' => 'High',
            'dispatched_team_id' => $teams[0]->id,
        ]);
        $completedIncident = Incident::factory()->create([
            'reported_at' => '2026-08-10 12:00:00',
            'category' => 'Fire',
            'barangay' => 'Mabolo',
            'status' => 'Completed',
            'severity' => 'Moderate',
            'dispatched_team_id' => $teams[1]->id,
        ]);
        $outOfRangeIncident = Incident::factory()->create([
            'reported_at' => '2026-08-11 10:00:00',
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'status' => 'Dispatched',
            'severity' => 'High',
            'dispatched_team_id' => $teams[0]->id,
        ]);

        foreach ([[$floodIncident, $teams[0]], [$completedIncident, $teams[1]], [$outOfRangeIncident, $teams[0]]] as [$incident, $team]) {
            $incident->history()->create([
                'status_id' => $dispatchedStatusId,
                'changed_by' => $admin->id,
                'response_team_id' => $team->id,
                'changed_at' => $incident->reported_at,
            ]);
        }

        $reportUrl = route('admin.reports.index', [
            'report_type' => 'daily',
            'date' => '2026-08-10',
        ]);
        $response = $this->actingAs($admin)->get($reportUrl)->assertOk();
        $this->assertSame(2, $response->viewData('totalIncidents'));

        $document = $this->reportDocument($response);
        $charts = (new \DOMXPath($document))->query('//*[@data-chart-card]');
        $this->assertSame(4, $charts->length);
        $this->assertSame(2, array_sum(array_column($this->chartSeries($response, 'line'), 'value')));
        $this->assertEquals(['Fire' => 1, 'Flood' => 1], array_column($this->chartSeries($response, 'horizontal-bar', 0), 'value', 'label'));
        $this->assertEquals(['Dispatched' => 1, 'Completed' => 1], array_column($this->chartSeries($response, 'donut'), 'value', 'colorKey'));
        $this->assertEquals(['Lahug' => 1, 'Mabolo' => 1], array_column($this->chartSeries($response, 'horizontal-bar', 1), 'value', 'label'));

        $chartFilters = [
            'category' => ['Flood'],
            'status' => ['Dispatched'],
            'barangay' => ['Lahug'],
            'search' => 'INC-'.str_pad((string) $floodIncident->id, 4, '0', STR_PAD_LEFT),
        ];
        $filtered = $this->get($reportUrl.'&'.http_build_query($chartFilters))->assertOk();

        $this->assertSame(1, $filtered->viewData('totalIncidents'));
        foreach (['line', 'horizontal-bar', 'donut'] as $type) {
            $this->assertSame(1, array_sum(array_column($this->chartSeries($filtered, $type), 'value')));
        }
        $this->assertSame([['label' => 'Flood', 'value' => 1]], $this->chartSeries($filtered, 'horizontal-bar', 0));
        $this->assertSame([['label' => 'Lahug', 'value' => 1]], $this->chartSeries($filtered, 'horizontal-bar', 1));

        $export = $this->get(route('admin.reports.export', [
            'report_type' => 'daily', 'date' => '2026-08-10',
            ...$chartFilters,
        ]))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $export->streamedContent();
        $this->assertStringContainsString('"Total incidents",1', $csv);
        $this->assertStringContainsString('INC-'.str_pad((string) $floodIncident->id, 4, '0', STR_PAD_LEFT), $csv);
        $this->assertStringNotContainsString('INC-'.str_pad((string) $completedIncident->id, 4, '0', STR_PAD_LEFT), $csv);
    }

    public function test_dispatcher_and_volunteer_are_denied_every_admin_record_and_report_route(): void
    {
        $incident = Incident::factory()->create();

        foreach (['dispatcher', 'volunteer'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('admin.incidents.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.incidents.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.incidents.store'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.incidents.show', $incident))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
        }
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    /** @return list<array<string, mixed>> */
    private function chartSeries(TestResponse $response, string $type, int $index = 0): array
    {
        $document = $this->reportDocument($response);
        $charts = (new \DOMXPath($document))->query(sprintf(
            '//*[@data-chart-card and @data-chart-type="%s"]',
            $type,
        ));
        $this->assertNotFalse($charts);
        $this->assertGreaterThan($index, $charts->length);

        return json_decode(
            $charts->item($index)->getAttribute('data-chart-series'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    private function reportDocument(TestResponse $response): \DOMDocument
    {
        $document = new \DOMDocument();
        $previousErrors = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        return $document;
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $slug, array $attributes = []): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create([
            ...$attributes,
            'role_id' => Role::where('slug', $slug)->value('id'),
            'is_active' => true,
        ]);

        if ($slug === 'volunteer') {
            $user->volunteerProfile()->create([
                'barangay' => 'Lahug',
                'verification_status' => 'verified',
            ]);
        }

        return $user;
    }
}
