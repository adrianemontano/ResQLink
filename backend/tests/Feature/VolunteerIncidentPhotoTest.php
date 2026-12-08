<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VolunteerIncidentPhotoTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class]);
        Storage::fake('local');
    }

    public function test_volunteer_form_offers_camera_capture(): void
    {
        $this->actingAs($this->verifiedVolunteer())
            ->get(route('volunteer.incidents.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('capture="environment"', false)
            ->assertSee('Take photo');
    }

    public function test_volunteer_can_submit_a_video_as_the_main_attachment(): void
    {
        $this->actingAs($this->verifiedVolunteer())
            ->post(route('volunteer.incidents.store'), $this->incidentData([
                'photo' => UploadedFile::fake()->create('incident.mp4', 2048, 'video/mp4'),
            ]))
            ->assertSessionHasNoErrors();

        $attachment = Incident::query()->latest('id')->firstOrFail()->photos()->firstOrFail();
        $this->assertSame('video', $attachment->media_type);
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    public function test_photo_taken_by_volunteer_is_shown_to_the_dispatcher(): void
    {
        $this->actingAs($this->verifiedVolunteer())
            ->post(route('volunteer.incidents.store'), $this->incidentData([
                // A real 1×1 PNG, so the test does not need the GD extension.
                'photo' => UploadedFile::fake()->createWithContent('incident.png', base64_decode(self::TINY_PNG)),
            ]))
            ->assertRedirect(route('volunteer.incidents.create'))
            ->assertSessionHasNoErrors();

        $incident = Incident::query()->with('photos')->latest('id')->firstOrFail();
        $photo = $incident->photos->first();
        $this->assertNotNull($photo);
        Storage::disk('local')->assertExists($photo->file_path);

        $dispatcher = $this->userWithRole('dispatcher');
        $photoUrl = route('dispatcher.incidents.photo.show', [$incident, $photo]);

        $this->actingAs($dispatcher)->get(route('dispatcher.incidents.show', $incident))
            ->assertOk()
            ->assertSee($photoUrl, false);
        $this->actingAs($dispatcher)->get($photoUrl)->assertOk();
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->actingAs($this->verifiedVolunteer())
            ->post(route('volunteer.incidents.store'), $this->incidentData([
                'photo' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_volunteer_can_add_a_photo_while_editing_a_report_without_one(): void
    {
        $volunteer = $this->verifiedVolunteer();
        $incident = $this->submitIncident($volunteer);

        $this->actingAs($volunteer)->get(route('volunteer.incidents.edit', $incident))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Take photo');

        $this->actingAs($volunteer)
            ->patch(route('volunteer.incidents.update', $incident), [
                'notes' => 'Photo added later.',
                'photo' => $this->tinyPng(),
            ])
            ->assertRedirect(route('volunteer.incidents.show', $incident))
            ->assertSessionHasNoErrors();

        $photo = $incident->photos()->firstOrFail();
        Storage::disk('local')->assertExists($photo->file_path);
    }

    public function test_edit_page_shows_existing_photo_to_its_reporter_only(): void
    {
        $volunteer = $this->verifiedVolunteer();
        $incident = $this->submitIncident($volunteer, withPhoto: true);
        $photo = $incident->photos()->firstOrFail();
        $photoUrl = route('volunteer.incidents.photo.show', [$incident, $photo]);

        $this->actingAs($volunteer)->get(route('volunteer.incidents.edit', $incident))
            ->assertOk()
            ->assertSee($photoUrl, false)
            ->assertDontSee('Take photo');
        $this->actingAs($volunteer)->get($photoUrl)->assertOk();

        $this->actingAs($this->verifiedVolunteer())->get($photoUrl)->assertForbidden();
    }

    public function test_report_details_page_shows_the_report_to_its_reporter_only(): void
    {
        $volunteer = $this->verifiedVolunteer();
        $incident = $this->submitIncident($volunteer, withPhoto: true);
        $photo = $incident->photos()->firstOrFail();

        $this->actingAs($volunteer)->get(route('volunteer.incidents.index'))
            ->assertOk()
            ->assertSee(route('volunteer.incidents.show', $incident), false);

        $this->actingAs($volunteer)->get(route('volunteer.incidents.show', $incident))
            ->assertOk()
            ->assertSee('INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT))
            ->assertSee('Report details')
            ->assertSee('Progress')
            ->assertSee(route('volunteer.incidents.photo.show', [$incident, $photo]), false)
            ->assertSee(route('volunteer.incidents.edit', $incident), false);

        $this->actingAs($this->verifiedVolunteer())
            ->get(route('volunteer.incidents.show', $incident))
            ->assertForbidden();
    }

    public function test_existing_photo_cannot_be_replaced_while_editing(): void
    {
        $volunteer = $this->verifiedVolunteer();
        $incident = $this->submitIncident($volunteer, withPhoto: true);

        $this->actingAs($volunteer)
            ->patch(route('volunteer.incidents.update', $incident), ['photo' => $this->tinyPng()])
            ->assertSessionHasErrors('photo');

        $this->assertSame(1, $incident->photos()->count());
    }

    private function submitIncident(User $volunteer, bool $withPhoto = false): Incident
    {
        $this->actingAs($volunteer)
            ->post(route('volunteer.incidents.store'), $this->incidentData($withPhoto ? ['photo' => $this->tinyPng()] : []))
            ->assertSessionHasNoErrors();

        return Incident::query()->latest('id')->firstOrFail();
    }

    private function tinyPng(): UploadedFile
    {
        // A real 1×1 PNG, so the test does not need the GD extension.
        return UploadedFile::fake()->createWithContent('incident.png', base64_decode(self::TINY_PNG));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function incidentData(array $overrides = []): array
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
            ...$overrides,
        ];
    }

    private function userWithRole(string $roleName): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', $roleName)->value('id'),
            'is_active' => true,
        ]);
    }

    private function verifiedVolunteer(): User
    {
        $volunteer = $this->userWithRole('volunteer');
        $volunteer->volunteerProfile()->create([
            'barangay' => 'Lahug',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);

        return $volunteer;
    }
}
