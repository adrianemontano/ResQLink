@php
    $roleOptions = $roles->mapWithKeys(fn ($role) => [
        $role->id => match ($role->name) {
            'admin' => 'Admin',
            'dispatcher' => 'Dispatcher',
            'volunteer' => 'Barangay Responder',
            default => ucfirst((string) $role->name),
        },
    ])->all();
    $selectedRoleId = old('role_id', $managedUser?->role_id ?? $roles->first()?->id ?? '');
@endphp

<div class="field">
    <label for="name">Name <span class="required-asterisk" aria-hidden="true">*</span></label>
    <input id="name" name="name" value="{{ old('name', $managedUser?->name) }}" autocomplete="name" required>
    @error('name')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

<div class="field">
    <label for="username">Username <span class="required-asterisk" aria-hidden="true">*</span></label>
    <input id="username" name="username" value="{{ old('username', $managedUser?->username) }}" autocomplete="username" required>
    @error('username')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

<div class="field">
    <label for="barangay">Barangay (required for Barangay Responders) <span class="required-asterisk" aria-hidden="true">*</span></label>
    <input id="barangay" name="barangay" value="{{ old('barangay', $managedUser?->volunteerProfile?->barangay) }}" maxlength="100">
    @error('barangay')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

<div class="field">
    <label for="email">Email <span class="required-asterisk" aria-hidden="true">*</span></label>
    <input id="email" name="email" type="email" value="{{ old('email', $managedUser?->email) }}" autocomplete="email" required>
    @error('email')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

<div class="field">
    <label for="role_id-dropdown-trigger">Role <span class="required-asterisk" aria-hidden="true">*</span></label>
    <x-dropdown
        id="role_id-dropdown"
        name="role_id"
        :options="$roleOptions"
        :value="$selectedRoleId"
        placeholder="Select a role"
        required
    />
    @error('role_id')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

<div class="inline-field">
    <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $managedUser?->is_active ?? true))>
    <label for="is_active">Active account</label>
</div>
