@php
    $roleNames = ['ADMIN' => 'Administrador', 'MODERATOR' => 'Moderador', 'USER' => 'Usuario'];
@endphp

<div>
    {{-- El selector solo aparece si el servidor permitiría el cambio (UserPolicy) --}}
    @cannot('updateRole', $user)
        <span @class([
            'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold',
            'bg-ink text-canvas' => $user->role === 'ADMIN',
            'bg-brand-soft text-brand-text' => $user->role === 'MODERATOR',
            'bg-sunken text-ink' => $user->role === 'USER',
        ])>
            {{ $user->role }}
        </span>
    @else
        <label for="role-{{ $user->id }}" class="sr-only">Rol de {{ $user->username }}</label>
        <select id="role-{{ $user->id }}" wire:change="updateRole($event.target.value)" class="text-sm !min-h-10 !py-1.5">
            @foreach ($roleNames as $value => $name)
                <option value="{{ $value }}" @selected($user->role === $value)>{{ $value }}</option>
            @endforeach
        </select>
    @endcannot

    @if (session()->has('message'))
        <p class="text-sm font-medium text-brand-text mt-1" role="status">
            {{ session('message') }}
        </p>
    @endif

    @error('role')
        <p class="text-sm font-medium text-danger-text mt-1" role="alert">
            {{ $message }}
        </p>
    @enderror
</div>
