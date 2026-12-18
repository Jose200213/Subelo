<x-app-layout>
    <x-slot name="title">Notificaciones</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-5">
        <div class="px-4 sm:px-0">
            <h1 class="display text-4xl sm:text-5xl text-ink">Notificaciones</h1>
            <p class="mt-1 text-muted">Votos, comentarios y avisos de moderación sobre tus crónicas.</p>
        </div>

        @if ($notifications->isEmpty())
            <x-empty-state icon="fa-bell" title="Todo tranquilo por aquí">
                No tienes notificaciones. Cuando alguien vote o comente tus posts, lo verás aquí.
            </x-empty-state>
        @else
            <ul class="border-y border-line-strong divide-y divide-line">
                @foreach ($notifications as $n)
                    @php($unread = is_null($n->read_at))
                    <li class="flex items-start gap-3 px-4 sm:px-5 py-4 {{ $unread ? 'bg-brand-soft/50' : '' }}">
                        <x-notification-icon :data="$n->data" />

                        <a href="{{ route('notifications.redirect', $n->id) }}" class="flex-1 min-w-0 group">
                            <span class="block break-words group-hover:underline {{ $unread ? 'font-semibold text-ink' : 'text-ink' }}">
                                {{ $n->data['message'] }}
                            </span>
                            <span class="text-sm text-muted">
                                {{ $n->created_at->diffForHumans() }}
                                @if ($unread)
                                    <span class="sr-only">(sin leer)</span>
                                @endif
                            </span>
                        </a>

                        @if ($unread)
                            <form method="POST" action="{{ route('notifications.read', $n->id) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span class="max-sm:sr-only">Marcar como leído</span>
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="px-4 sm:px-0">
            {{ $notifications->links() }}
        </div>
    </div>
</x-app-layout>
