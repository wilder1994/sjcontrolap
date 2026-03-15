<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Asignaciones por usuario') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Usuario') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Correo electrónico') }}</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">{{ __('Acceso') }}</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-600">{{ __('Acciones') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($responsibles as $responsible)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-gray-900">{{ $responsible->name }}</div>
                                            @if ($responsible->worker)
                                                <div class="text-xs text-gray-500">{{ $responsible->worker->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">{{ $responsible->email }}</td>
                                        <td class="px-3 py-2">
                                            @if ($responsible->isAdmin())
                                                <span class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700">
                                                    {{ __('Administrador') }}
                                                </span>
                                            @else
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($responsible->modulePermissions() as $module)
                                                        <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-700">
                                                            {{ \App\Models\User::moduleOptions()[$module] ?? $module }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <a href="{{ route('portfolios.edit', $responsible) }}" class="text-indigo-600 hover:text-indigo-900">
                                                {{ __('Gestionar asignaciones') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-6 text-center text-gray-500">
                                            {{ __('No hay usuarios registrados.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
