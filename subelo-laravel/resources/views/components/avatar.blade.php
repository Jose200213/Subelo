@props(['user', 'size' => 'size-8'])

{{-- Avatar de un usuario. El texto alternativo es siempre el username, nunca el nombre real --}}
<img src="{{ $user->profile_photo_url }}" alt="{{ $user->username }}" loading="lazy" decoding="async"
    {{ $attributes->merge(['class' => "{$size} rounded-full object-cover bg-sunken shrink-0"]) }} />
