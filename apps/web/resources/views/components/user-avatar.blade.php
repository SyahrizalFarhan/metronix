{{-- resources/views/components/user-avatar.blade.php --}}
@props(['user'])

<span {{ $attributes }}>
    @if ($user->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="" class="avatar-img">
    @else
        {{ $user->initials }}
    @endif
</span>