<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Usuarios') }}
            </h2>
            <a href="{{ route('users.create') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                {{ __('Nuevo usuario') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ showClientsModal: false, modalUserName: '', modalClients: [] }">
        <div class="max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Nombre') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Correo electrónico') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Acceso') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Trabajador') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Módulos') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Clientes asignados') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Estado') }}</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-600">{{ __('Acciones') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($users as $user)
                                    @php
                                        $modules = $user->modulePermissions();
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-gray-900">{{ $user->name }}</div>
                                            @if ($user->worker?->role)
                                                <div class="text-xs text-gray-500">{{ $user->worker->role }}</div>
                                            @elseif ($user->position?->name)
                                                <div class="text-xs text-gray-500">{{ $user->position->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">{{ $user->email }}</td>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-gray-900">
                                                {{ $user->isAdmin() ? __('Administrador') : __('Personalizado') }}
                                            </div>
                                            @if ($user->responsibilityLevel)
                                                <div class="text-xs text-gray-500">
                                                    {{ __('Transferencias') }}: {{ $user->responsibilityLevel->level }} - {{ $user->responsibilityLevel->name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($user->worker)
                                                <div class="font-medium text-gray-900">{{ $user->worker->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $user->worker->client?->name ?? __('Sin cliente') }}</div>
                                            @else
                                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                    {{ $user->isAdmin() ? __('Sin vinculo') : __('Sin empleado asignado') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($user->isAdmin())
                                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                                    {{ __('Todos los módulos') }}
                                                </span>
                                            @elseif (!empty($modules))
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($modules as $module)
                                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-700">
                                                            {{ $moduleOptions[$module] ?? $module }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-gray-500">-</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <button
                                                type="button"
                                                class="text-xs font-medium text-indigo-600 hover:text-indigo-900"
                                                @click='
                                                    modalUserName = @js($user->name);
                                                    modalClients = @js($user->clients->pluck('name')->values());
                                                    showClientsModal = true;
                                                '
                                            >
                                                {{ __('Ver clientes') }}
                                            </button>
                                        </td>
                                        <td class="px-3 py-2">
                                            <span class="{{ $user->is_active ? 'text-green-700' : 'text-gray-500' }}">
                                                {{ $user->is_active ? __('Activo') : __('Inactivo') }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-right space-x-2">
                                            <a href="{{ route('users.edit', $user) }}" class="text-indigo-600 hover:text-indigo-900">
                                                {{ __('Editar') }}
                                            </a>
                                            <form method="POST" action="{{ route('users.status', $user) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                                <button class="text-xs text-amber-600 hover:text-amber-900">
                                                    {{ $user->is_active ? __('Desactivar') : __('Activar') }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-xs text-red-600 hover:text-red-900" onclick="return confirm(@js(__('¿Eliminar usuario?')))">
                                                    {{ __('Eliminar') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-3 py-6 text-center text-gray-500">
                                            {{ __('Sin usuarios registrados.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>
                </div>
            </div>
        </div>

        <div
            x-show="showClientsModal"
            x-transition.opacity
            class="fixed inset-0 z-[1300] flex items-center justify-center bg-black/50 p-4"
            style="display: none;"
            @click.self="showClientsModal = false"
        >
            <div class="w-full max-w-lg rounded-lg bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        {{ __('Clientes asignados') }}:
                        <span class="font-medium" x-text="modalUserName"></span>
                    </h3>
                    <button
                        type="button"
                        class="text-lg leading-none text-gray-500 hover:text-gray-700"
                        @click="showClientsModal = false"
                        aria-label="{{ __('Cerrar') }}"
                    >
                        X
                    </button>
                </div>
                <div class="max-h-80 overflow-y-auto px-5 py-4">
                    <ul class="space-y-2 text-sm text-gray-700" x-show="modalClients.length > 0">
                        <template x-for="(clientName, idx) in modalClients" :key="idx">
                            <li class="rounded border border-gray-200 px-3 py-2" x-text="clientName"></li>
                        </template>
                    </ul>
                    <p class="text-sm text-gray-500" x-show="modalClients.length === 0">
                        {{ __('Sin clientes asignados.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
