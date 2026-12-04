<?php

namespace Tests\Feature;

use App\Models\ResponseTeam;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_team_and_manage_its_member_names(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->post(route('admin.teams.store'), [
            'name' => 'Foxtrot Medical Unit',
            'code' => 'TEAM-FOXTROT',
            'type' => 'Medical / EMS',
            'team_leader' => 'Ben Dee',
        ])->assertRedirect(route('admin.teams.index'));

        $team = ResponseTeam::query()->where('code', 'TEAM-FOXTROT')->firstOrFail();
        $team->update(['members' => "Alex Rivera, Bea Santos\nCara Lim"]);
        $this->assertSame(['Alex Rivera', 'Bea Santos', 'Cara Lim'], $team->fresh()->memberNames());
        $memberRoute = route('admin.teams.members.store', $team);

        $this->actingAs($admin)->post($memberRoute, ['member_name' => 'Maya Cruz'])
            ->assertRedirect(route('admin.teams.index'));
        $this->assertSame(['Alex Rivera', 'Bea Santos', 'Cara Lim', 'Maya Cruz'], $team->fresh()->memberNames());

        $this->actingAs($admin)->post($memberRoute, ['member_name' => 'maya cruz'])
            ->assertSessionHasErrors('member_name');
        $this->assertCount(4, $team->fresh()->memberNames());

        $this->actingAs($admin)->delete(route('admin.teams.members.destroy', $team), [
            'member_name' => 'Maya Cruz',
        ])->assertRedirect(route('admin.teams.index'));
        $this->assertSame(['Alex Rivera', 'Bea Santos', 'Cara Lim'], $team->fresh()->memberNames());
    }

    public function test_admin_can_view_and_update_response_team_details(): void
    {
        $admin = $this->createUser('admin');
        $team = ResponseTeam::query()->create([
            'name' => 'Test Alpha Rescue Team',
            'code' => 'TEAM-TEST-ALPHA',
            'type' => 'Search & Rescue',
            'team_leader' => 'Alex Rivera',
            'members' => "Alex Rivera\nMaya Cruz",
            'contact_number' => '0917-100-0001',
            'barangay' => 'Lahug',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teams.show', $team))
            ->assertOk()
            ->assertSeeText('Test Alpha Rescue Team')
            ->assertSeeText('Alex Rivera')
            ->assertSeeText('Maya Cruz')
            ->assertSeeText('Lahug');

        $this->actingAs($admin)
            ->get(route('admin.teams.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.teams.show', $team).'"', false)
            ->assertSee('data-row-navigation', false)
            ->assertSeeText('View')
            ->assertDontSee('<th>Members</th>', false);

        $this->actingAs($admin)
            ->get(route('admin.teams.edit', $team))
            ->assertOk()
            ->assertSeeText('Edit Response Team')
            ->assertDontSee('name="members"', false);

        $this->actingAs($admin)
            ->get(route('admin.teams.show', $team))
            ->assertSee('name="member_names[]"', false)
            ->assertSee('data-add-team-member-field', false);

        $this->actingAs($admin)
            ->put(route('admin.teams.update', $team), [
                'name' => 'Test Alpha Rescue Unit',
                'code' => 'TEAM-TEST-ALPHA',
                'type' => 'Search & Rescue',
                'team_leader' => 'Maya Cruz',
                'contact_number' => '0917-200-0001',
                'barangay' => 'Cebu City',
                'latitude' => '10.3157',
                'longitude' => '123.8854',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.teams.show', $team));

        $this->assertDatabaseHas('response_teams', [
            'id' => $team->id,
            'name' => 'Test Alpha Rescue Unit',
            'team_leader' => 'Maya Cruz',
            'contact_number' => '0917-200-0001',
            'barangay' => 'Cebu City',
            'is_active' => false,
        ]);
        $this->assertSame(['Alex Rivera', 'Maya Cruz'], $team->fresh()->memberNames());
    }

    public function test_admin_can_add_multiple_members_from_team_details(): void
    {
        $admin = $this->createUser('admin');
        $team = ResponseTeam::query()->create([
            'name' => 'Team With New Roster',
            'type' => 'Search & Rescue',
            'members' => 'Existing Member',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.teams.members.batch', $team), [
                'member_names' => ['Maya Cruz', ' Alex Rivera '],
            ])
            ->assertRedirect(route('admin.teams.show', $team))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['Existing Member', 'Maya Cruz', 'Alex Rivera'],
            $team->fresh()->memberNames(),
        );

        $this->actingAs($admin)
            ->post(route('admin.teams.members.batch', $team), [
                'member_names' => ['Existing Member', 'Duplicate Attempt'],
            ])
            ->assertSessionHasErrors('member_names');
        $this->assertSame(
            ['Existing Member', 'Maya Cruz', 'Alex Rivera'],
            $team->fresh()->memberNames(),
        );
    }

    public function test_non_admin_cannot_manage_team_members(): void
    {
        $dispatcher = $this->createUser('dispatcher');
        $team = ResponseTeam::query()->create([
            'name' => 'Alpha Rescue Team',
            'type' => 'Search & Rescue',
            'is_active' => true,
        ]);

        $this->actingAs($dispatcher)
            ->post(route('admin.teams.members.store', $team), ['member_name' => 'Maya Cruz'])
            ->assertForbidden();
        $this->actingAs($dispatcher)
            ->post(route('admin.teams.members.batch', $team), ['member_names' => ['Maya Cruz']])
            ->assertForbidden();

        $this->actingAs($dispatcher)->get(route('admin.teams.show', $team))->assertForbidden();
        $this->actingAs($dispatcher)->get(route('admin.teams.edit', $team))->assertForbidden();
        $this->actingAs($dispatcher)->put(route('admin.teams.update', $team), [])->assertForbidden();

        $this->assertSame([], $team->fresh()->memberNames());
    }

    public function test_admin_can_filter_teams_by_status_and_search_team_leader(): void
    {
        $admin = $this->createUser('admin');
        ResponseTeam::query()->create([
            'name' => 'Foxtrot Medical Unit',
            'team_leader' => 'Maya Cruz',
            'is_active' => true,
        ]);
        ResponseTeam::query()->create([
            'name' => 'Bravo Rescue Unit',
            'team_leader' => 'Alex Rivera',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teams.index', ['search' => 'Maya', 'status' => 'active']))
            ->assertOk()
            ->assertSeeText('Foxtrot Medical Unit')
            ->assertDontSeeText('Bravo Rescue Unit');

        $this->actingAs($admin)
            ->get(route('admin.teams.index', ['search' => 'Bravo', 'status' => 'inactive']))
            ->assertOk()
            ->assertSeeText('Bravo Rescue Unit')
            ->assertDontSeeText('Foxtrot Medical Unit');
    }

    private function createUser(string $roleName): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->create([
            'role_id' => Role::query()->where('name', $roleName)->value('id'),
        ]);
    }
}
