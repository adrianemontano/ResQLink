<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerDocument;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploads_volunteer_document_to_private_storage(): void
    {
        Storage::fake(VolunteerDocument::DISK);
        $admin = $this->createUser('admin');
        $volunteer = $this->createVolunteer();

        $this->actingAs($admin)->post(route('admin.users.documents.store', $volunteer), [
            'document_type' => 'barangay_clearance',
            'document' => UploadedFile::fake()->create('clearance.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $document = VolunteerDocument::query()->firstOrFail();

        $this->assertSame('pending', $document->review_status);
        $this->assertSame('clearance.pdf', $document->original_filename);
        $this->assertSame($volunteer->id, (int) $document->volunteer_profile_id);
        $this->assertSame('pending', $volunteer->volunteerProfile->fresh()->verification_status);
        Storage::disk(VolunteerDocument::DISK)->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_duplicate_document_type_and_bad_file_return_field_errors(): void
    {
        Storage::fake(VolunteerDocument::DISK);
        $admin = $this->createUser('admin');
        $volunteer = $this->createVolunteer();
        $route = route('admin.users.documents.store', $volunteer);

        $this->actingAs($admin)->post($route, [
            'document_type' => 'endorsement_letter',
            'document' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ]);
        $this->actingAs($admin)->post($route, [
            'document_type' => 'endorsement_letter',
            'document' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('document_type');
        $this->actingAs($admin)->post($route, [
            'document_type' => 'barangay_clearance',
            'document' => UploadedFile::fake()->create('script.exe', 10),
        ])->assertSessionHasErrors('document');

        $this->assertDatabaseCount('volunteer_documents', 1);
    }

    public function test_only_admin_can_download_and_review_documents_of_the_matching_volunteer(): void
    {
        Storage::fake(VolunteerDocument::DISK);
        $admin = $this->createUser('admin');
        $volunteer = $this->createVolunteer();
        $otherVolunteer = $this->createVolunteer();
        $this->actingAs($admin)->post(route('admin.users.documents.store', $volunteer), [
            'document_type' => 'certificate_of_residency',
            'document' => UploadedFile::fake()->create('residency.pdf', 10, 'application/pdf'),
        ]);
        $document = VolunteerDocument::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.users.documents.show', [$volunteer, $document]))->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.users.documents.review.show', [$volunteer, $document]))
            ->assertOk()
            ->assertSeeText($document->typeLabel())
            ->assertSeeText('Download')
            ->assertSeeText('Approve')
            ->assertSeeText('Reject');
        $this->actingAs($admin)
            ->get(route('admin.users.documents.preview', [$volunteer, $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)
            ->get(route('admin.users.edit', $volunteer))
            ->assertOk()
            ->assertSee('data-editing="false"', false)
            ->assertSeeText('View/Review')
            ->assertSee('data-user-edit-actions hidden', false)
            ->assertSee(route('admin.users.documents.review.show', [$volunteer, $document]), false)
            ->assertSee('>View</a>', false);
        $this->actingAs($admin)->get(route('admin.users.documents.show', [$otherVolunteer, $document]))->assertNotFound();
        $this->actingAs($admin)
            ->get(route('admin.users.documents.review.show', [$otherVolunteer, $document]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.users.documents.review', [$volunteer, $document]), ['review_status' => 'approved'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $document->fresh()->review_status);
        $this->assertSame($admin->id, (int) $document->fresh()->reviewed_by);

        $this->actingAs($this->createUser('dispatcher'))
            ->get(route('admin.users.documents.show', [$volunteer, $document]))->assertForbidden();
        $this->actingAs($volunteer)
            ->patch(route('admin.users.documents.review', [$volunteer, $document]), ['review_status' => 'approved'])
            ->assertForbidden();
    }

    public function test_admin_can_verify_volunteer_only_after_every_required_document_is_approved(): void
    {
        $admin = $this->createUser('admin');
        $volunteer = $this->createVolunteer([], 'pending');
        $verificationRoute = route('admin.users.verification', $volunteer);

        $this->actingAs($admin)->patch($verificationRoute)->assertSessionHasErrors('verification');
        $this->assertSame('pending', $volunteer->volunteerProfile->fresh()->verification_status);

        foreach (array_keys(VolunteerDocument::TYPES) as $type) {
            VolunteerDocument::query()->create([
                'volunteer_profile_id' => $volunteer->id,
                'document_type' => $type,
                'file_path' => "volunteer-documents/{$type}.pdf",
                'review_status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        }

        $this->actingAs($admin)->patch($verificationRoute)->assertSessionHasNoErrors();
        $this->assertSame('verified', $volunteer->volunteerProfile->fresh()->verification_status);
        $this->assertNotNull($volunteer->volunteerProfile->fresh()->verified_at);
    }

    public function test_rejecting_a_required_document_returns_verified_volunteer_to_pending(): void
    {
        $admin = $this->createUser('admin');
        $volunteer = $this->createVolunteer([], 'verified');
        $profile = $volunteer->volunteerProfile;
        $profile->update(['verified_at' => now()]);
        $document = VolunteerDocument::query()->create([
            'volunteer_profile_id' => $volunteer->id,
            'document_type' => 'endorsement_letter',
            'file_path' => 'volunteer-documents/endorsement-letter.pdf',
            'review_status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.documents.review', [$volunteer, $document]), ['review_status' => 'rejected'])
            ->assertSessionHasNoErrors();

        $this->assertSame('pending', $profile->fresh()->verification_status);
        $this->assertNull($profile->fresh()->verified_at);
    }

    public function test_inactive_or_unverified_volunteers_are_rejected_on_direct_requests(): void
    {
        $inactive = $this->createVolunteer(['is_active' => false]);
        $unverified = $this->createVolunteer([], 'pending');

        foreach ([$inactive, $unverified] as $volunteer) {
            $this->actingAs($volunteer)->get(route('volunteer.dashboard'))->assertForbidden();
            $this->actingAs($volunteer)->get(route('volunteer.incidents.create'))->assertForbidden();
            $this->actingAs($volunteer)->post(route('volunteer.incidents.store'), [])->assertForbidden();
            $this->actingAs($volunteer)->postJson('/api/incidents', [])->assertForbidden();
        }
    }

    public function test_duplicate_account_details_and_password_mismatch_show_field_errors(): void
    {
        $admin = $this->createUser('admin');
        $existing = $this->createUser('dispatcher');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Another User',
            'username' => $existing->username,
            'email' => $existing->email,
            'role_id' => $existing->role_id,
            'password' => 'Dispatcher@12345',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['username', 'email', 'password']);
    }

    public function test_admin_can_create_volunteer_with_documents_in_the_same_form(): void
    {
        Storage::fake(VolunteerDocument::DISK);
        $admin = $this->createUser('admin');
        $volunteerRoleId = Role::query()->where('name', 'volunteer')->value('id');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="documents[endorsement_letter]"', false)
            ->assertSee('data-document-dropzone', false)
            ->assertSeeText('Upload Documents')
            ->assertSeeText('Select the Barangay Responder role above to enable document uploads.');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Volunteer',
            'username' => 'new-volunteer',
            'email' => 'new-volunteer@example.test',
            'role_id' => $volunteerRoleId,
            'barangay' => 'Lahug',
            'password' => 'Volunteer@12345',
            'password_confirmation' => 'Volunteer@12345',
            'documents' => [
                'endorsement_letter' => UploadedFile::fake()->create('endorsement.pdf', 100, 'application/pdf'),
                'barangay_clearance' => UploadedFile::fake()->create('clearance.jpg', 100, 'image/jpeg'),
            ],
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $volunteer = User::query()->where('username', 'new-volunteer')->firstOrFail();
        $this->assertSame('pending', $volunteer->volunteerProfile->verification_status);
        $this->assertDatabaseCount('volunteer_documents', 2);

        foreach (VolunteerDocument::query()->where('volunteer_profile_id', $volunteer->id)->get() as $document) {
            $this->assertSame('pending', $document->review_status);
            Storage::disk(VolunteerDocument::DISK)->assertExists($document->file_path);
        }
    }

    public function test_creation_documents_are_volunteer_only_and_validate_file_types(): void
    {
        $admin = $this->createUser('admin');
        $baseFields = [
            'name' => 'New Account',
            'email' => 'new-account@example.test',
            'password' => 'Account@12345',
            'password_confirmation' => 'Account@12345',
        ];

        $this->actingAs($admin)->post(route('admin.users.store'), $baseFields + [
            'username' => 'dispatcher-with-document',
            'role_id' => Role::query()->where('name', 'dispatcher')->value('id'),
            'documents' => [
                'endorsement_letter' => UploadedFile::fake()->create('endorsement.pdf', 100, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('documents');

        $this->actingAs($admin)->post(route('admin.users.store'), $baseFields + [
            'username' => 'volunteer-with-bad-document',
            'role_id' => Role::query()->where('name', 'volunteer')->value('id'),
            'barangay' => 'Lahug',
            'documents' => [
                'endorsement_letter' => UploadedFile::fake()->create('script.exe', 100, 'application/x-msdownload'),
            ],
        ])->assertSessionHasErrors('documents.endorsement_letter');
    }

    public function test_changing_role_creates_and_removes_volunteer_profile(): void
    {
        $admin = $this->createUser('admin');
        $user = $this->createUser('dispatcher');
        $volunteerRoleId = Role::query()->where('name', 'volunteer')->value('id');
        $fields = [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'is_active' => '1',
        ];

        $this->actingAs($admin)->put(route('admin.users.update', $user), $fields + [
            'role_id' => $volunteerRoleId,
            'barangay' => 'Lahug',
        ]);
        $this->assertDatabaseHas('volunteer_profiles', ['user_id' => $user->id, 'verification_status' => 'pending']);

        $this->actingAs($admin)->put(route('admin.users.update', $user), $fields + ['role_id' => $user->role_id]);
        $this->assertDatabaseMissing('volunteer_profiles', ['user_id' => $user->id]);
    }

    public function test_admin_can_filter_user_accounts_by_volunteer_verification(): void
    {
        $admin = $this->createUser('admin');
        $pendingVolunteer = $this->createVolunteer(['name' => 'Pending Volunteer'], 'pending');
        $this->createVolunteer(['name' => 'Verified Volunteer'], 'verified');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['verification' => 'pending']))
            ->assertOk()
            ->assertSeeText($pendingVolunteer->name)
            ->assertDontSeeText('Verified Volunteer');
    }

    public function test_admin_can_search_user_accounts_by_name_username_and_email(): void
    {
        $admin = $this->createUser('admin');
        $nameMatch = $this->createUser('dispatcher', [
            'name' => 'Searchable Name',
            'username' => 'dispatcher-name',
            'email' => 'dispatcher-name@example.test',
        ]);
        $usernameMatch = $this->createUser('admin', [
            'name' => 'Another Account',
            'username' => 'searchable-user',
            'email' => 'another-account@example.test',
        ]);
        $emailMatch = $this->createUser('volunteer', [
            'name' => 'Email Match',
            'username' => 'email-match',
            'email' => 'searchable-email@example.test',
        ]);
        $this->createUser('dispatcher', [
            'name' => 'Unrelated Account',
            'username' => 'unrelated',
            'email' => 'unrelated@example.test',
        ]);

        foreach ([
            'Searchable Name' => $nameMatch,
            'searchable-user' => $usernameMatch,
            'searchable-email' => $emailMatch,
        ] as $search => $match) {
            $this->actingAs($admin)
                ->get(route('admin.users.index', ['search' => $search]))
                ->assertOk()
                ->assertSeeText($match->name)
                ->assertSee('data-row-url="'.route('admin.users.edit', $match).'"', false)
                ->assertSee('<th>Status</th>', false)
                ->assertSee('<th>Action</th>', false)
                ->assertSee('>Review</a>', false)
                ->assertDontSeeText('Deactivate')
                ->assertDontSeeText('Unrelated Account');
        }

        $this->actingAs($admin)->get(route('admin.users.edit', $nameMatch))
            ->assertOk()
            ->assertSee('admin-user-review-card', false)
            ->assertSeeText($nameMatch->name)
            ->assertSeeText('Back to User Management');
    }

    public function test_admin_cannot_deactivate_or_demote_own_account(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->patch(route('admin.users.activation', $admin))->assertSessionHasErrors('account');
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role_id' => Role::query()->where('name', 'dispatcher')->value('id'),
            'is_active' => '1',
        ])->assertSessionHasErrors('account');

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    /** @param array<string, mixed> $attributes */
    private function createUser(string $roleName, array $attributes = []): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->create(array_merge([
            'role_id' => Role::query()->where('name', $roleName)->value('id'),
        ], $attributes));
    }

    /** @param array<string, mixed> $attributes */
    private function createVolunteer(array $attributes = [], string $verification = 'verified'): User
    {
        $volunteer = $this->createUser('volunteer', $attributes);
        $volunteer->volunteerProfile()->create(['barangay' => 'Lahug', 'verification_status' => $verification]);

        return $volunteer;
    }
}
