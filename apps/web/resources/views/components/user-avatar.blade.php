{{-- resources/views/components/user-avatar.blade.php --}}
@props(['user'])
 
<span {{ $attributes }}>
    @if ($url = $user->avatar_url)
        <img src="{{ $url }}" alt="" decoding="async" class="avatar-img">
    @else
        {{ $user->initials }}
    @endif
</span>