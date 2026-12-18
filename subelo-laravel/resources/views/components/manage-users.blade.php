<section id="usuarios" class="panel-section" aria-labelledby="usuarios-titulo">
    <div class="panel-section-head">
        <h2 id="usuarios-titulo" class="display text-2xl text-ink">Gestionar usuarios</h2>
        <p class="text-sm text-muted">Total: {{ $users->total() }} usuarios</p>
    </div>

    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Usuario</th>
                    <th scope="col">Rol</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="!text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="tabular-nums text-muted whitespace-nowrap">{{ $user->id }}</td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('users.show', $user->username) }}" class="inline-flex items-center gap-2.5 min-h-11 sm:min-h-0 font-semibold text-ink hover:underline">
                                <x-avatar :user="$user" size="size-8" />
                                {{ $user->username }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap">
                            <livewire:change-role :user="$user" :key="'role-' . $user->id" />
                        </td>
                        <td class="whitespace-nowrap">
                            {{-- is_banned y suspended_until llegan precargados (PanelController) --}}
                            @if ($user->is_banned)
                                <span class="inline-flex items-center gap-2 font-semibold text-danger-text">
                                    <span class="inline-block w-2.5 h-3.5 rounded-[2px] bg-danger" aria-hidden="true"></span>Baneado
                                </span>
                            @elseif ($user->suspended_until)
                                <span class="inline-flex items-center gap-2 font-semibold text-warn-text">
                                    <span class="inline-block w-2.5 h-3.5 rounded-[2px] bg-warn" aria-hidden="true"></span>Suspendido hasta el {{ $user->suspended_until->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-muted">Activo</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                @can('viewHistory', [App\Models\Sanction::class, $user])
                                    <livewire:user-sanctions :user-id="$user->id" :target="$user"
                                        :count="(int) $user->sanctions_count" :key="'sanctions-' . $user->id" />
                                @endcan
                                @can('create', [App\Models\Sanction::class, $user])
                                    <livewire:sanction-user :user-id="$user->id" :username="$user->username"
                                        :key="'sanction-' . $user->id" />
                                @endcan
                                @can('delete', $user)
                                    <livewire:delete-item :type="'user'" :user-id="$user->id" :label="$user->username" :key="'delete-user-' . $user->id" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="px-4 sm:px-0 py-4 border-t border-line">
            {{ $users->links() }}
        </div>
    @endif
</section>
