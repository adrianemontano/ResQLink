<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Role;
use App\Models\ResponseTeam;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DispatcherIncidentCoordinationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_can_view_and_filter_the_incident_queue(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $this->createIncident(['category' => 'Flood', 'barangay' => 'Lahug (Pob.)', 'severity' => 'Critical']);
        $this->createIncident(['category' => 'Fire', 'barangay' => 'Mabolo', 'severity' => 'Low']);

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index'))
            ->assertOk()
            ->assertSee('Flood')
            ->assertSee('Fire')
            ->assertSee('data-dispatcher-dropdown', false)
            ->assertSee('Search or select barangay');

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index', ['category' => 'Fire']))
            ->assertOk()->assertSee('Mabolo')->assertDontSee('Lahug (Pob.)');

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index', ['barangay' => 'Lahug (Pob.)']))
            ->assertOk()->assertSee('Lahug (Pob.)')->assertDontSee('Mabolo');

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index', ['barangay' => 'Lahu']))
            ->assertOk()->assertDontSee('Lahug (Pob.)')->assertDontSee('Mabolo');
    }

    public function test_dispatcher_can_filter_the_incident_queue_by_severity(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $this->createIncident(['category' => 'Flood', 'severity' => 'Critical']);
        $this->createIncident(['category' => 'Fire', 'severity' => 'Low']);

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index', ['severity' => 'Critical']))
            ->assertOk()
            ->assertSee('Flood')
            ->assertDontSee('Fire');
    }

    public function test_dispatcher_queue_prioritizes_severity_before_workflow_stage_and_time(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $low = $this->createIncident(['severity' => 'Low', 'status' => 'Reported']);
        $critical = $this->createIncident(['severity' => 'Critical', 'status' => 'Completed']);
        $high = $this->createIncident(['severity' => 'High', 'status' => 'Reported']);

        $response = $this->actingAs($dispatcher)->get(route('dispatcher.incidents.index'));

        $response->assertOk()->assertSeeInOrder([
            'INC-'.str_pad((string) $critical->id, 4, '0', STR_PAD_LEFT),
            'INC-'.str_pad((string) $high->id, 4, '0', STR_PAD_LEFT),
            'INC-'.str_pad((string) $low->id, 4, '0', STR_PAD_LEFT),
        ]);
    }

    public function test_dispatcher_can_view_details_and_map_shell(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $incident = $this->createIncident(['barangay' => 'Lahug', 'impact_radius' => 80]);

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.show', $incident))
            ->assertOk()->assertSee('Incident Summary')->assertSee('Lahug')->assertSee('80')->assertSee('metres');
        $this->actingAs($dispatcher)->get(route('dispatcher.map'))
            ->assertOk()
            ->assertSee('data-resqlink-map', false)
            ->assertSee('Incident overview')
            ->assertSee('id="map-category-filter"', false)
            ->assertSee('data-overview-field="category"', false)
            ->assertSee('data-overview-field="impactRadius"', false)
            ->assertDontSee('data-marker-endpoint', false);
    }

    public function test_dispatcher_map_feed_returns_database_incidents_as_geojson(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $incident = $this->createIncident([
            'latitude' => 10.3157,
            'longitude' => 123.8854,
            'impact_radius' => 300,
            'category' => 'Flood',
            'severity' => 'High',
            'nearest_landmark' => 'Community Hall',
            'notes' => 'Water level rising.',
        ]);

        $this->actingAs($dispatcher)->getJson(route('dispatcher.map.incidents'))
            ->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonPath('features.0.geometry.coordinates.0', 123.8854)
            ->assertJsonPath('features.0.geometry.coordinates.1', 10.3157)
            ->assertJsonPath('features.0.properties.id', $incident->id)
            ->assertJsonPath('features.0.properties.status', 'Reported')
            ->assertJsonPath('features.0.properties.impact_radius', 300.0)
            ->assertJsonPath('features.0.properties.category', 'Flood')
            ->assertJsonPath('features.0.properties.severity', 'High')
            ->assertJsonPath('features.0.properties.nearest_landmark', 'Community Hall')
            ->assertJsonPath('features.0.properties.notes', 'Water level rising.');
    }

    public function test_dispatcher_availability_tracks_every_team_attached_to_a_dispatch(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $primaryTeam = ResponseTeam::create([
            'name' => 'Primary Response Team',
            'type' => 'Rescue',
            'is_active' => true,
        ]);
        $additionalTeam = ResponseTeam::create([
            'name' => 'Additional Response Team',
            'type' => 'Medical',
            'is_active' => true,
        ]);
        $incident = $this->createIncident([
            'status' => 'Dispatched',
            'dispatched_team_id' => $primaryTeam->id,
        ]);
        $incident->responseTeams()->attach([
            $primaryTeam->id => ['status' => 'active', 'dispatched_at' => now()],
            $additionalTeam->id => ['status' => 'active', 'dispatched_at' => now()],
        ]);

        $this->actingAs($dispatcher)
            ->get(route('dispatcher.teams.availability', ['status' => 'on_mission']))
            ->assertOk()
            ->assertSee('Primary Response Team')
            ->assertSee('Additional Response Team')
            ->assertSee('INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT));

        $this->actingAs($dispatcher)
            ->get(route('dispatcher.teams.availability.show', $additionalTeam))
            ->assertOk()
            ->assertSee('Additional Response Team')
            ->assertSee('INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT));
    }

    public function test_valid_status_update_records_dispatcher_history(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $incident = $this->createIncident(['status' => 'Reported']);

        $this->actingAs($dispatcher)->patch(route('dispatcher.incidents.status', $incident), [
            'status' => 'Received',
            'changed_at' => now()->format('Y-m-d H:i:s'),
            'notes' => 'Dispatcher reviewed the report.',
        ])->assertRedirect(route('dispatcher.incidents.show', $incident));

        $statusId = DB::table('incident_statuses')->where('name', 'Received')->value('id');
        $this->assertDatabaseHas('incidents', ['id' => $incident->id, 'status_id' => $statusId]);
        $this->assertDatabaseHas('incident_histories', ['incident_id' => $incident->id, 'changed_by' => $dispatcher->id, 'status_id' => $statusId]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $dispatcher = $this->userWithRole('dispatcher');
        $this->seedReferenceData();
        $incident = $this->createIncident(['status' => 'Reported']);

        $response = $this->from(route('dispatcher.incidents.show', $incident))
            ->actingAs($dispatcher)
            ->patch(route('dispatcher.incidents.status', $incident), [
                'status' => 'Completed',
                'changed_at' => now()->format('Y-m-d H:i:s'),
                'notes' => 'Invalid transition check.',
            ]);

        $response->assertRedirect(route('dispatcher.incidents.show', $incident));
        $errors = $response->getSession()->get('errors');
        $this->assertSame(
            'Reported incidents can only move to Received next.',
            $errors['default']['messages']['status'][0],
        );

        $this->assertSame('Reported', $incident->fresh()->status);
    }

    public function test_non_dispatchers_are_denied_and_completed_incidents_remain_visible(): void
    {
        $this->seedReferenceData();
        $this->createIncident(['status' => 'Completed']);
        $volunteer = $this->userWithRole('volunteer');
        $this->actingAs($volunteer)->get(route('dispatcher.dashboard'))->assertForbidden();
        $this->actingAs($volunteer)->get(route('dispatcher.map'))->assertForbidden();
        $this->actingAs($volunteer)->getJson(route('dispatcher.map.incidents'))->assertForbidden();
        $this->actingAs($this->userWithRole('dispatcher'))->get(route('dispatcher.dashboard'))
            ->assertOk()->assertSee('Completed Incidents')->assertSee('1');
    }

    private function userWithRole(string $slug): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id'), 'is_active' => true]);
    }

    private function seedReferenceData(): void
    {
        $this->seed(ReferenceDataSeeder::class);
    }

    private function createIncident(array $overrides = []): Incident
    {
        $category = $overrides['category'] ?? 'Flood';
        $barangay = $overrides['barangay'] ?? 'Lahug';
        $severity = $overrides['severity'] ?? 'Moderate';
        $status = $overrides['status'] ?? 'Reported';
        DB::table('barangays')->updateOrInsert(['name' => $barangay], ['created_at' => now(), 'updated_at' => now()]);

        return Incident::factory()->create([
            ...$overrides,
            'category' => $category, 'barangay' => $barangay, 'severity' => $severity, 'status' => $status,
            'category_id' => DB::table('incident_categories')->where('name', $category)->value('id'),
            'barangay_id' => DB::table('barangays')->where('name', $barangay)->value('id'),
            'severity_id' => DB::table('severity_levels')->where('name', $severity)->value('id'),
            'status_id' => DB::table('incident_statuses')->where('name', $status)->value('id'),
        ]);
    }
}
