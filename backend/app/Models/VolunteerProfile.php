<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'barangay', 'verification_status', 'verified_at'])]
class VolunteerProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VolunteerDocument::class, 'volunteer_profile_id', 'user_id');
    }

    public function hasApprovedRequiredDocuments(): bool
    {
        $approvedTypes = $this->documents()
            ->where('review_status', 'approved')
            ->whereIn('document_type', array_keys(VolunteerDocument::TYPES))
            ->distinct()
            ->pluck('document_type')
            ->all();

        return array_diff(array_keys(VolunteerDocument::TYPES), $approvedTypes) === [];
    }
}
