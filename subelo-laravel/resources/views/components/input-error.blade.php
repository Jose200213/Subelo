@props(['for'])

@error($for)
    <p {{ $attributes->merge(['class' => 'flex items-start gap-1.5 text-sm font-medium text-danger-text']) }} role="alert">
        <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
        <span>{{ $message }}</span>
    </p>
@enderror
