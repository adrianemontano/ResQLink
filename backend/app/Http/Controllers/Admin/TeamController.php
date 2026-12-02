<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResponseTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $requestedSearch = $request->query('search', '');
        $search = is_string($requestedSearch) ? trim($requestedSearch) : '';
        $requestedStatus = $request->query('status', 'all');
        $selectedStatus = is_string($requestedStatus)
            && in_array($requestedStatus, ['all', 'active', 'inactive'], true)
            ? $requestedStatus
            : 'all';
        $requestedPerPage = $request->query('per_page');
        $perPage = in_array($requestedPerPage, ['10', '25', '50'], true)
            ? (int) $requestedPerPage
            : 10;

        $query = ResponseTeam::query()->withCount('incidents');
        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('team_leader', 'like', '%'.$search.'%');
            });
        }

        if ($selectedStatus !== 'all') {
            $query->where('is_active', $selectedStatus === 'active');
        }

        $teams = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('admin.teams.index', compact('teams', 'perPage', 'search', 'selectedStatus'));
    }

    public function show(ResponseTeam $team): View
    {
        return view('admin.teams.show', [
            'team' => $team->loadCount('incidents'),
        ]);
    }

    public function edit(ResponseTeam $team): View
    {
        return view('admin.teams.edit', compact('team'));
    }

    public function update(Request $request, ResponseTeam $team): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('response_teams', 'name')->ignore($team->id)],
            'code' => ['nullable', 'string', 'max:32', Rule::unique('response_teams', 'code')->ignore($team->id)],
            'type' => ['required', 'string', 'max:80'],
            'team_leader' => ['nullable', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['required', 'boolean'],
        ]);

        $team->update($data);

        return redirect()->route('admin.teams.show', $team)->with('status', 'Response team updated.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:response_teams,name'],
            'code' => ['nullable', 'string', 'max:32', 'unique:response_teams,code'],
            'type' => ['required', 'string', 'max:80'],
            'team_leader' => ['nullable', 'string', 'max:120'],
            'members' => ['nullable', 'string', 'max:1000'],
            'contact_number' => ['nullable', 'string', 'max:30'],
        ]);

        $data['is_active'] = true;

        ResponseTeam::query()->create($data);

        return redirect()->route('admin.teams.index')->with('status', 'Response team created.');
    }

    public function addMember(Request $request, ResponseTeam $team): RedirectResponse
    {
        $memberName = trim($request->validate([
            'member_name' => ['required', 'string', 'max:120'],
        ])['member_name']);

        if ($memberName === '' || preg_match('/[,\r\n]/', $memberName)) {
            throw ValidationException::withMessages([
                'member_name' => 'Enter one member name without commas or line breaks.',
            ]);
        }

        $members = $team->memberNames();
        $normalizedName = mb_strtolower($memberName);
        if (collect($members)->contains(fn (string $member): bool => mb_strtolower($member) === $normalizedName)) {
            throw ValidationException::withMessages([
                'member_name' => 'That member is already listed on this team.',
            ]);
        }

        $members[] = $memberName;
        $storedMembers = implode("\n", $members);
        if (mb_strlen($storedMembers) > 1000) {
            throw ValidationException::withMessages([
                'member_name' => 'This team has reached its member-list limit.',
            ]);
        }

        $team->update(['members' => $storedMembers]);

        return redirect()->route('admin.teams.index')->with('status', 'Team member added.');
    }

    public function addMembers(Request $request, ResponseTeam $team): RedirectResponse
    {
        $data = $request->validate([
            'member_names' => ['required', 'array', 'min:1', 'max:20'],
            'member_names.*' => ['nullable', 'string', 'max:120'],
        ]);
        $newMembers = collect($data['member_names'])
            ->map(fn (?string $member): string => trim($member ?? ''))
            ->filter()
            ->values()
            ->all();

        if ($newMembers === []) {
            throw ValidationException::withMessages([
                'member_names' => 'Enter at least one team member name.',
            ]);
        }

        $members = $team->memberNames();
        $normalizedNames = array_map('mb_strtolower', $members);
        foreach ($newMembers as $memberName) {
            if (preg_match('/[,\r\n]/', $memberName)) {
                throw ValidationException::withMessages([
                    'member_names' => 'Enter one member name per field.',
                ]);
            }

            $normalizedName = mb_strtolower($memberName);
            if (in_array($normalizedName, $normalizedNames, true)) {
                throw ValidationException::withMessages([
                    'member_names' => 'A team member is already listed. Remove duplicates and try again.',
                ]);
            }

            $members[] = $memberName;
            $normalizedNames[] = $normalizedName;
        }

        $storedMembers = implode("\n", $members);
        if (mb_strlen($storedMembers) > 1000) {
            throw ValidationException::withMessages([
                'member_names' => 'This team has reached its member-list limit.',
            ]);
        }

        $team->update(['members' => $storedMembers]);

        return redirect()->route('admin.teams.show', $team)
            ->with('status', count($newMembers).' team member(s) added.');
    }

    public function removeMember(Request $request, ResponseTeam $team): RedirectResponse
    {
        $memberName = trim($request->validate([
            'member_name' => ['required', 'string', 'max:120'],
        ])['member_name']);
        $normalizedName = mb_strtolower($memberName);
        $members = $team->memberNames();
        $remainingMembers = array_values(array_filter(
            $members,
            fn (string $member): bool => mb_strtolower($member) !== $normalizedName,
        ));

        if (count($remainingMembers) === count($members)) {
            throw ValidationException::withMessages([
                'member_name' => 'That team member is no longer listed.',
            ]);
        }

        $team->update([
            'members' => $remainingMembers === [] ? null : implode("\n", $remainingMembers),
        ]);

        $redirectRoute = $request->input('return_to') === 'show'
            ? 'admin.teams.show'
            : 'admin.teams.index';

        return redirect()->route($redirectRoute, $team)->with('status', 'Team member removed.');
    }

    public function toggle(ResponseTeam $team): RedirectResponse
    {
        $team->update(['is_active' => ! $team->is_active]);

        return redirect()->route('admin.teams.index')->with('status', 'Response team status updated.');
    }
}
