<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountProfilePictureTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_users_of_each_role_can_upload_change_and_remove_their_own_profile_picture(): void
    {
        Storage::fake('local');

        foreach (['admin', 'dispatcher', 'volunteer'] as $roleName) {
            $user = $this->createWebUser($roleName, [
                'first_name' => ucfirst($roleName),
                'last_name' => 'Member',
            ]);

            $this->actingAs($user)
                ->get(route($roleName.'.account.edit'))
                ->assertOk()
                ->assertSee('Account Role')
                ->assertSee('Account Status')
                ->assertSee('Edit Profile')
                ->assertSee('Change Password')
                ->assertSee('PH +63');

            $this->actingAs($user)
                ->get(route($roleName.'.account.edit', ['edit' => 1]))
                ->assertOk()
                ->assertSee('enctype="multipart/form-data"', false)
                ->assertSee('data-profile-picture', false)
                ->assertSee('data-profile-picture-dropzone', false)
                ->assertSee('user-profile-picture.js', false);

            $firstUpload = UploadedFile::fake()->createWithContent('first.png', base64_decode(self::TINY_PNG));
            $this->actingAs($user)
                ->put(route($roleName.'.account.update', ['edit' => 1]), $this->profilePayload($user, [
                    'profile_picture' => $firstUpload,
                ]))
                ->assertRedirect(route($roleName.'.account.edit'))
                ->assertSessionHasNoErrors();

            $user->refresh();
            $firstPath = $user->profile_picture_path;
            $this->assertNotNull($firstPath);
            Storage::disk('local')->assertExists($firstPath);

            $firstAvatarUrl = route('users.avatar', ['user' => $user->getRouteKey(), 'v' => sha1($firstPath)]);
            $this->actingAs($user)->get(route($roleName.'.account.edit'))
                ->assertOk()
                ->assertSee($firstAvatarUrl, false);
            $this->actingAs($user)->get($firstAvatarUrl)->assertOk();

            $secondUpload = UploadedFile::fake()->createWithContent('second.png', base64_decode(self::TINY_PNG));
            $this->actingAs($user)
                ->put(route($roleName.'.account.update', ['edit' => 1]), $this->profilePayload($user, [
                    'profile_picture' => $secondUpload,
                ]))
                ->assertRedirect(route($roleName.'.account.edit'))
                ->assertSessionHasNoErrors();

            $user->refresh();
            $secondPath = $user->profile_picture_path;
            $this->assertNotNull($secondPath);
            $this->assertNotSame($firstPath, $secondPath);
            Storage::disk('local')->assertMissing($firstPath);
            Storage::disk('local')->assertExists($secondPath);

            $secondAvatarUrl = route('users.avatar', ['user' => $user->getRouteKey(), 'v' => sha1($secondPath)]);
            $this->actingAs($user)->get(route($roleName.'.account.edit'))
                ->assertOk()
                ->assertSee($secondAvatarUrl, false)
                ->assertDontSee($firstAvatarUrl, false);

            $this->actingAs($user)
                ->put(route($roleName.'.account.update', ['edit' => 1]), $this->profilePayload($user, [
                    'remove_profile_picture' => '1',
                ]))
                ->assertRedirect(route($roleName.'.account.edit'))
                ->assertSessionHasNoErrors();

            $user->refresh();
            $this->assertNull($user->profile_picture_path);
            Storage::disk('local')->assertMissing($secondPath);
            $this->actingAs($user)->get(route('users.avatar', $user))->assertNotFound();
            $this->actingAs($user)->get(route($roleName.'.account.edit'))
                ->assertOk()
                ->assertDontSee($secondAvatarUrl, false);
        }
    }

    public function test_updated_profile_picture_is_reflected_immediately_in_admin_user_list(): void
    {
        Storage::fake('local');

        $admin = $this->createWebUser('admin');
        $dispatcher = $this->createWebUser('dispatcher', [
            'first_name' => 'Elena',
            'last_name' => 'Cruz',
        ]);

        $this->actingAs($dispatcher)
            ->put(route('dispatcher.account.update', ['edit' => 1]), $this->profilePayload($dispatcher, [
                'profile_picture' => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(self::TINY_PNG)),
            ]))
            ->assertRedirect(route('dispatcher.account.edit'));

        $dispatcher->refresh();
        $avatarUrl = route('users.avatar', [
            'user' => $dispatcher->getRouteKey(),
            'v' => sha1((string) $dispatcher->profile_picture_path),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($avatarUrl, false);
    }

    public function test_invalid_profile_picture_is_rejected_and_existing_picture_is_kept(): void
    {
        Storage::fake('local');

        $dispatcher = $this->createWebUser('dispatcher');
        $validUpload = UploadedFile::fake()->createWithContent('valid.png', base64_decode(self::TINY_PNG));

        $this->actingAs($dispatcher)
            ->put(route('dispatcher.account.update', ['edit' => 1]), $this->profilePayload($dispatcher, [
                'profile_picture' => $validUpload,
            ]))
            ->assertRedirect(route('dispatcher.account.edit'));

        $existingPath = $dispatcher->fresh()->profile_picture_path;
        $this->assertNotNull($existingPath);

        $this->actingAs($dispatcher)
            ->from(route('dispatcher.account.edit', ['edit' => 1]))
            ->put(route('dispatcher.account.update', ['edit' => 1]), $this->profilePayload($dispatcher, [
                'profile_picture' => UploadedFile::fake()->create('script.pdf', 100, 'application/pdf'),
            ]))
            ->assertRedirect(route('dispatcher.account.edit', ['edit' => 1]))
            ->assertSessionHasErrors('profile_picture');

        $this->actingAs($dispatcher)
            ->from(route('dispatcher.account.edit', ['edit' => 1]))
            ->put(route('dispatcher.account.update', ['edit' => 1]), $this->profilePayload($dispatcher, [
                'profile_picture' => UploadedFile::fake()->create('huge.png', 25000, 'image/png'),
            ]))
            ->assertRedirect(route('dispatcher.account.edit', ['edit' => 1]))
            ->assertSessionHasErrors('profile_picture');

        $this->assertSame($existingPath, $dispatcher->fresh()->profile_picture_path);
        Storage::disk('local')->assertExists($existingPath);
    }

    public function test_user_cannot_modify_another_users_profile_picture_via_account_update(): void
    {
        Storage::fake('local');

        $dispatcher = $this->createWebUser('dispatcher');
        $otherUser = $this->createWebUser('admin', [
            'profile_picture_path' => 'profile-pictures/other-user.png',
        ]);

        $this->actingAs($dispatcher)
            ->put(route('dispatcher.account.update', ['edit' => 1]), $this->profilePayload($dispatcher, [
                'user_id' => $otherUser->id,
                'id' => $otherUser->id,
                'profile_picture_path' => 'profile-pictures/hijacked.png',
                'profile_picture' => UploadedFile::fake()->createWithContent('mine.png', base64_decode(self::TINY_PNG)),
                'remove_profile_picture' => '1',
            ]))
            ->assertRedirect(route('dispatcher.account.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('profile-pictures/other-user.png', $otherUser->fresh()->profile_picture_path);
        $this->assertNotNull($dispatcher->fresh()->profile_picture_path);
        $this->assertNotSame('profile-pictures/hijacked.png', $dispatcher->fresh()->profile_picture_path);
    }

    public function test_admin_create_user_page_renders_redesigned_profile_and_password_sections(): void
    {
        $admin = $this->createWebUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('data-profile-picture-dropzone', false)
            ->assertSee('PH +63')
            ->assertSee('Active Account')
            ->assertSee('Temporary Password')
            ->assertSee('Create User');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => $user->first_name ?? 'Test',
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name ?? 'User',
            'suffix' => $user->suffix,
            'username' => $user->username,
            'email' => $user->email,
            'contact_number' => $user->contact_number,
        ], $overrides);
    }

    /** @param array<string, mixed> $attributes */
    private function createWebUser(string $roleName, array $attributes = []): User
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create(array_merge([
            'role_id' => Role::query()->where('name', $roleName)->value('id'),
            'first_name' => 'Test',
            'last_name' => ucfirst($roleName),
            'is_active' => true,
        ], $attributes));

        if ($roleName === 'volunteer') {
            $user->volunteerProfile()->create([
                'barangay' => 'Lahug',
                'verification_status' => 'verified',
            ]);
        }

        return $user;
    }
}


