<div class="md:col-span-1 flex justify-between">
    <div class="px-4 sm:px-0">
        <h2 class="display text-2xl text-ink">{{ $title }}</h2>

        <p class="mt-2 text-sm text-muted">
            {{ $description }}
        </p>
    </div>

    <div class="px-4 sm:px-0">
        {{ $aside ?? '' }}
    </div>
</div>
