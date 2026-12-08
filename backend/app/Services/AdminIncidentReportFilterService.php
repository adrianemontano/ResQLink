<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\ResponseTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class AdminIncidentReportFilterService
{
    /** @var array<string, string> */
    private const FILTER_COLUMNS = [
        'category' => 'category',
        'status' => 'status',
        'barangay' => 'barangay',
        'severity' => 'severity',
    ];

    /** @var list<string> */
    private const SEARCHABLE_COLUMNS = [
        'category', 'barangay', 'landmark', 'nearest_landmark', 'notes', 'status', 'severity',
    ];

    /** @var list<string> */
    private const NUMERIC_COLUMNS = [
        'affected_population', 'persons_count', 'latitude', 'longitude', 'impact_radius',
    ];

    /** @return array<string, array<string, string>> */
    public function options(): array
    {
        $options = [];

        foreach (self::FILTER_COLUMNS as $filter => $column) {
            $options[$filter] = Incident::query()
                ->selectRaw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label")
                ->groupBy('label')
                ->orderBy('label')
                ->pluck('label')
                ->mapWithKeys(fn (string $label) => [$label => $label])
                ->all();
        }

        $options['response_team'] = Schema::hasTable('response_teams')
            ? ResponseTeam::query()->orderBy('name')->pluck('name', 'id')
                ->mapWithKeys(fn (string $name, int $id) => [(string) $id => $name])->all()
            : [];

        return $options;
    }

    /** @param array<string, mixed> $filters */
    public function apply(Builder $query, array $filters): void
    {
        foreach (self::FILTER_COLUMNS as $filter => $column) {
            $values = $this->selectedValues($filters[$filter] ?? []);
            if ($values === []) {
                continue;
            }

            $query->where(function (Builder $query) use ($column, $values): void {
                $knownValues = array_values(array_diff($values, ['Unknown']));
                if ($knownValues !== []) {
                    $query->whereIn('incidents.'.$column, $knownValues);
                }
                if (in_array('Unknown', $values, true)) {
                    if ($knownValues === []) {
                        $query->whereNull('incidents.'.$column)->orWhere('incidents.'.$column, '');
                    } else {
                        $query->orWhereNull('incidents.'.$column)->orWhere('incidents.'.$column, '');
                    }
                }
            });
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        $teamIds = $this->selectedValues($filters['response_team'] ?? []);
        if ($teamIds !== []) {
            $this->applyTeamFilter($query, $teamIds);
        }
    }

    /** @param mixed $values @return list<string> */
    private function selectedValues(mixed $values): array
    {
        return array_values(array_unique(array_filter(
            array_map('strval', (array) $values),
            fn (string $value) => $value !== '',
        )));
    }

    /** @param list<string> $teamIds */
    private function applyTeamFilter(Builder $query, array $teamIds): void
    {
        $query->where(function (Builder $teamQuery) use ($teamIds): void {
            $hasSource = false;
            if (Schema::hasColumn('incidents', 'dispatched_team_id')) {
                $teamQuery->whereIn('incidents.dispatched_team_id', $teamIds);
                $hasSource = true;
            }

            if (Schema::hasTable('incident_response_teams') && Schema::hasTable('response_teams')) {
                $method = $hasSource ? 'orWhereHas' : 'whereHas';
                $teamQuery->{$method}('responseTeams', fn (Builder $teams) => $teams->whereIn('response_teams.id', $teamIds));
                $hasSource = true;
            }

            if (Schema::hasTable('incident_histories') && Schema::hasColumn('incident_histories', 'response_team_id')) {
                $method = $hasSource ? 'orWhereHas' : 'whereHas';
                $teamQuery->{$method}('history', fn (Builder $history) => $history->whereIn('response_team_id', $teamIds));
                $hasSource = true;
            }

            if (! $hasSource) {
                $teamQuery->whereRaw('1 = 0');
            }
        });
    }

    private function applySearch(Builder $query, string $search): void
    {
        $identifier = ctype_digit($search)
            ? (int) $search
            : (preg_match('/^INC-(\d+)$/i', $search, $matches) === 1 ? (int) $matches[1] : null);
        $pattern = '%'.$search.'%';
        $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [$search];

        $query->where(function (Builder $query) use ($identifier, $pattern, $terms): void {
            if ($identifier !== null) {
                $query->whereKey($identifier);
            }
            foreach (self::SEARCHABLE_COLUMNS as $column) {
                $query->orWhere('incidents.'.$column, 'like', $pattern);
            }
            foreach (self::NUMERIC_COLUMNS as $column) {
                $query->orWhereRaw('CAST(incidents.'.$column.' AS CHAR) LIKE ?', [$pattern]);
            }
            $query->orWhereRaw(
                'CAST(COALESCE(incidents.reported_at, incidents.created_at) AS CHAR) LIKE ?',
                [$pattern],
            );
            foreach (['reporter', 'volunteer'] as $relationship) {
                $query->orWhereHas($relationship, fn (Builder $user) => $this->matchUser($user, $terms));
            }
        });
    }

    /** @param list<string> $terms */
    private function matchUser(Builder $user, array $terms): void
    {
        foreach ($terms as $term) {
            $user->where(function (Builder $fields) use ($term): void {
                foreach (['name', 'first_name', 'last_name', 'email', 'username'] as $column) {
                    $fields->orWhere($column, 'like', '%'.$term.'%');
                }
            });
        }
    }
}
