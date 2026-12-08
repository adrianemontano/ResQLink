<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'first_name', 'middle_name', 'last_name', 'suffix', 'profile_picture_path', 'contact_number', 'username', 'email', 'password', 'role_id', 'is_active', 'must_change_password', 'password_changed_at'])]
#[Hidden(['password', 'remember_token', 'profile_picture_path'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function getNameAttribute(?string $value): string
    {
        if ($value !== null && $value !== '') {
            return $value;
        }

        return implode(' ', array_filter([
            $this->attributes['first_name'] ?? null,
            $this->attributes['middle_name'] ?? null,
            $this->attributes['last_name'] ?? null,
            $this->attributes['suffix'] ?? null,
        ], fn ($part) => $part !== null && $part !== ''));
    }

    public function getFirstNameAttribute(?string $value): ?string
    {
        if ($value !== null) {
            return $value;
        }

        $parts = preg_split('/\s+/', trim((string) ($this->attributes['name'] ?? '')), 2);

        return $parts[0] ?? null;
    }

    public function getLastNameAttribute(?string $value): ?string
    {
        if ($value !== null) {
            return $value;
        }

        $parts = preg_split('/\s+/', trim((string) ($this->attributes['name'] ?? '')), 2);

        return $parts[1] ?? null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function volunteerProfile(): HasOne
    {
        return $this->hasOne(VolunteerProfile::class);
    }

    /**
     * Teams the user is a member of. A Barangay Responder belongs to at most one.
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)->withTimestamps();
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        return $this->role !== null && in_array($this->role->name, $roles, true);
    }

    public function canAccessWeb(): bool
    {
        return $this->is_active
            && $this->hasRole(['admin', 'dispatcher', 'volunteer'])
            && (! $this->hasRole('volunteer') || $this->volunteerProfile?->verification_status === 'verified');
    }
}
