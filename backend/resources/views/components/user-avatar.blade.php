@props(['user', 'class' => ''])

@php
    $initial = mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1));
    $pictureUrl = $user->profile_picture_path
        ? route('users.avatar', ['user' => $user->getRouteKey(), 'v' => sha1($user->profile_picture_path)])
        : null;
@endphp

<span {{ $attributes->class(['user-avatar', $class]) }} role="img" aria-label="{{ $user->name }} profile picture">
    @if ($user->profile_picture_path)
        <img src="{{ $pictureUrl }}" alt="" loading="lazy">
    @else
        <span aria-hidden="true">{{ $initial ?: '?' }}</span>
    @endif
</span>
