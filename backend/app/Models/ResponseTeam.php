<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'type', 'team_leader', 'members', 'contact_number', 'is_active', 'barangay', 'latitude', 'longitude'])]
class ResponseTeam extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'dispatched_team_id');
    }

    /**
     * @return HasMany<ResponseTeamAudit, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(ResponseTeamAudit::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return array<int, string>
     */
    public function memberNames(): array
    {
        return collect(preg_split('/[\r\n,]+/', (string) $this->members) ?: [])
            ->map(fn (string $member): string => trim($member))
            ->filter()
            ->unique(fn (string $member): string => mb_strtolower($member))
            ->values()
            ->all();
    }
}
