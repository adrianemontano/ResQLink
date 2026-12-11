<?php

namespace Tests\Feature;

use App\Models\IncidentPhoto;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VolunteerIncidentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_volunteer_sees_confirmation_after_submitting_incident(): void
    {
        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class]);
        $volunteer = $this->verifiedVolunteer();

        $this->actingAs($volunteer)->get(route('volunteer.incidents.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('capture="environment"', false)
            ->assertSee('Take photo')
            ->assertSee('Mabolo');

        $response = $this->actingAs($volunteer)->post(
            route('volunteer.incidents.store'),
            $this->incidentData(),
        );

        $response->assertRedirect(route('volunteer.incidents.create'))
            ->assertSessionHas('incident', fn (array $incident): bool => $incident['status'] === 'Reported'
                && $incident['severity'] === 'High'
            );

        $this->get(route('volunteer.incidents.create'))
            ->assertOk()
            ->assertSee('was submitted')
            ->assertSee('INC-0001');

        $this->assertDatabaseHas('incidents', [
            'volunteer_id' => $volunteer->id,
            'category' => 'Flood',
            'status' => 'Reported',
        ]);
    }

    public function test_volunteer_photo_is_saved_with_the_incident(): void
    {
        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class]);
        Storage::fake('local');

        $tinyPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        );
        $this->actingAs($this->verifiedVolunteer())
            ->post(route('volunteer.incidents.store'), [
                ...$this->incidentData(),
                'photo' => UploadedFile::fake()->createWithContent('incident.png', $tinyPng),
            ])
            ->assertRedirect(route('volunteer.incidents.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incident_photos', [
            'original_name' => 'incident.png',
        ]);
        $photo = IncidentPhoto::query()->firstOrFail();
        Storage::disk('local')->assertExists($photo->file_path);
    }

    private function verifiedVolunteer(): User
    {
        $volunteer = User::factory()->create([
            'role_id' => Role::query()->where('slug', 'volunteer')->value('id'),
            'is_active' => true,
        ]);
        $volunteer->volunteerProfile()->create([
            'barangay' => 'Lahug',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);

        return $volunteer;
    }

    /**
     * @return array<string, int|string>
     */
    private function incidentData(): array
    {
        return [
            'category' => 'Flood',
            'barangay' => 'Lahug',
            'nearest_landmark' => 'Barangay Hall',
            'affected_population' => 25,
            'latitude' => 10.3302,
            'longitude' => 123.8988,
            'impact_radius' => 300,
            'notes' => 'Water is rising.',
        ];
    }
}
