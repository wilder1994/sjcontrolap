@php
    $shouldOpenMotorcycleModal = $requiresMotorcycleProfile
        || $errors->has('motorcycle_profile')
        || $errors->has('motorcycle_plate')
        || $errors->has('motorcycle_brand')
        || $errors->has('motorcycle_soat_expires_at')
        || $errors->has('motorcycle_technical_review_expires_at')
        || $errors->has('ownership_card_photo')
        || $errors->has('soat_photo')
        || $errors->has('technical_review_photo');
@endphp

<x-app-layout>
    <div class="py-10" x-data="{ showMotorcycleModal: @js($shouldOpenMotorcycleModal) }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-800">Patrullaje</h1>
                    <p class="text-sm text-gray-500">Turnos, recorridos y revistas de puestos.</p>
                </div>
                @can('create', App\Models\PatrolShift::class)
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            @click="showMotorcycleModal = true"
                        >
                            Datos de vehiculo
                        </button>
                        <a href="{{ route('patrol.shifts.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Iniciar turno
                        </a>
                    </div>
                @endcan
            </div>

            @if (session('status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('motorcycle_profile'))
                <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    {{ $errors->first('motorcycle_profile') }}
                </div>
            @endif

            @if ($errors->has('supervisor_profile'))
                <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first('supervisor_profile') }}
                </div>
            @endif

            @if ($requiresMotorcycleProfile)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
                    <div class="text-sm font-medium text-amber-800">
                        Debe registrar o actualizar los datos del vehiculo antes de iniciar turno.
                    </div>
                </div>
            @endif

            @if ($activeShift)
                <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-6 shadow-sm">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="flex-1 space-y-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Turno activo</div>
                                    <div class="mt-1 text-lg font-semibold text-gray-900">
                                        {{ $activeShift->started_at?->format('Y-m-d H:i') }}
                                    </div>
                                </div>
                                <a href="{{ route('patrol.shifts.show', $activeShift) }}" class="inline-flex items-center justify-center rounded-md bg-white px-4 py-2 text-sm font-medium text-indigo-700 shadow-sm ring-1 ring-inset ring-indigo-200 hover:bg-indigo-100">
                                    Abrir turno
                                </a>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                <div class="rounded-lg border border-white/70 bg-white/70 p-4">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Supervisor</div>
                                    <div class="mt-1 text-sm text-gray-800">{{ $activeShift->user?->name }}</div>
                                    <div class="text-xs text-gray-500">Cedula: {{ $activeShift->supervisor_document }}</div>
                                </div>
                                <div class="rounded-lg border border-white/70 bg-white/70 p-4">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Motocicleta</div>
                                    <div class="mt-1 text-sm text-gray-800">{{ $activeShift->motorcycle?->plate ?? 'Sin registro' }}</div>
                                    <div class="text-xs text-gray-500">{{ trim(($activeShift->motorcycle?->brand ?? '') . ' ' . ($activeShift->motorcycle?->line ?? '')) }}</div>
                                </div>
                                <div class="rounded-lg border border-white/70 bg-white/70 p-4">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kilometraje inicial</div>
                                    <div class="mt-1 text-sm text-gray-800">{{ number_format((int) $activeShift->start_odometer, 0, ',', '.') }}</div>
                                </div>
                                <div class="rounded-lg border border-white/70 bg-white/70 p-4">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ultimas ubicaciones</div>
                                    <div class="mt-1 text-sm text-gray-800">{{ $activeShift->locations_count }} pings recientes</div>
                                </div>
                            </div>

                            @if ($activeShift->handover_notes)
                                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                    <div class="font-medium">Observaciones de recibo</div>
                                    <div class="mt-1">{{ $activeShift->handover_notes }}</div>
                                </div>
                            @endif

                            <div class="border-t border-indigo-100 pt-6">
                                <h2 class="text-base font-semibold text-gray-800">Checklist inicial</h2>
                                <div class="mt-4 grid gap-6 md:grid-cols-2">
                                    <div>
                                        <div class="text-sm font-medium text-gray-700">Supervisor</div>
                                        <div class="mt-3 space-y-2">
                                            @foreach ($supervisorChecklist as $label)
                                                <div class="flex items-center gap-2 text-sm text-gray-700">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</span>
                                                    <span>{{ $label }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-700">Motocicleta</div>
                                        <div class="mt-3 space-y-2">
                                            @foreach ($motorcycleChecklist as $label)
                                                <div class="flex items-center gap-2 text-sm text-gray-700">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</span>
                                                    <span>{{ $label }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-base font-semibold text-gray-800">Historial reciente</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Supervisor</th>
                                <th class="px-5 py-3">Inicio</th>
                                <th class="px-5 py-3">Estado</th>
                                <th class="px-5 py-3">Moto</th>
                                <th class="px-5 py-3">Visitas</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($shifts as $shift)
                                <tr>
                                    <td class="px-5 py-4 text-gray-700">{{ $shift->user?->name }}</td>
                                    <td class="px-5 py-4 text-gray-700">{{ $shift->started_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $shift->isOpen() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700' }}">
                                            {{ $shift->isOpen() ? 'Abierto' : 'Cerrado' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-gray-700">{{ $shift->motorcycle?->plate ?? 'N/A' }}</td>
                                    <td class="px-5 py-4 text-gray-700">{{ $shift->visits->count() }}</td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('patrol.shifts.show', $shift) }}" class="text-indigo-600 hover:text-indigo-800">Ver turno</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">
                                        No hay turnos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-5 py-4">
                    {{ $shifts->links() }}
                </div>
            </div>

            <div
                x-cloak
                x-show="showMotorcycleModal"
                x-transition.opacity
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/50 p-4"
                @click.self="showMotorcycleModal = false"
            >
                <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Datos del vehiculo</h2>
                            <p class="text-sm text-gray-500">Registro maestro de la motocicleta del supervisor.</p>
                        </div>
                        <button type="button" class="text-sm text-gray-500 hover:text-gray-700" @click="showMotorcycleModal = false">
                            Cerrar
                        </button>
                    </div>

                    <form method="POST" action="{{ route('patrol.motorcycle.store') }}" enctype="multipart/form-data" class="space-y-6 px-6 py-6">
                        @csrf

                        <div class="grid gap-4 md:grid-cols-3">
                            <div>
                                <x-input-label for="motorcycle_plate" :value="__('Placa')" />
                                <x-text-input id="motorcycle_plate" name="motorcycle_plate" type="text" class="mt-1 block w-full" :value="old('motorcycle_plate', $motorcycle?->plate)" required />
                                <x-input-error :messages="$errors->get('motorcycle_plate')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_brand" :value="__('Marca')" />
                                <x-text-input id="motorcycle_brand" name="motorcycle_brand" type="text" class="mt-1 block w-full" :value="old('motorcycle_brand', $motorcycle?->brand)" required />
                                <x-input-error :messages="$errors->get('motorcycle_brand')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_line" :value="__('Linea')" />
                                <x-text-input id="motorcycle_line" name="motorcycle_line" type="text" class="mt-1 block w-full" :value="old('motorcycle_line', $motorcycle?->line)" />
                                <x-input-error :messages="$errors->get('motorcycle_line')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_model" :value="__('Modelo')" />
                                <x-text-input id="motorcycle_model" name="motorcycle_model" type="text" class="mt-1 block w-full" :value="old('motorcycle_model', $motorcycle?->model)" />
                                <x-input-error :messages="$errors->get('motorcycle_model')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_color" :value="__('Color')" />
                                <x-text-input id="motorcycle_color" name="motorcycle_color" type="text" class="mt-1 block w-full" :value="old('motorcycle_color', $motorcycle?->color)" />
                                <x-input-error :messages="$errors->get('motorcycle_color')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_cylinder_capacity" :value="__('Cilindraje')" />
                                <x-text-input id="motorcycle_cylinder_capacity" name="motorcycle_cylinder_capacity" type="text" class="mt-1 block w-full" :value="old('motorcycle_cylinder_capacity', $motorcycle?->cylinder_capacity)" />
                                <x-input-error :messages="$errors->get('motorcycle_cylinder_capacity')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_internal_code" :value="__('Codigo interno')" />
                                <x-text-input id="motorcycle_internal_code" name="motorcycle_internal_code" type="text" class="mt-1 block w-full" :value="old('motorcycle_internal_code', $motorcycle?->internal_code)" />
                                <x-input-error :messages="$errors->get('motorcycle_internal_code')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_soat_expires_at" :value="__('Vencimiento SOAT')" />
                                <x-text-input id="motorcycle_soat_expires_at" name="motorcycle_soat_expires_at" type="date" class="mt-1 block w-full" :value="old('motorcycle_soat_expires_at', optional($motorcycle?->soat_expires_at)->format('Y-m-d'))" required />
                                <x-input-error :messages="$errors->get('motorcycle_soat_expires_at')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="motorcycle_technical_review_expires_at" :value="__('Vencimiento tecnomecanica')" />
                                <x-text-input id="motorcycle_technical_review_expires_at" name="motorcycle_technical_review_expires_at" type="date" class="mt-1 block w-full" :value="old('motorcycle_technical_review_expires_at', optional($motorcycle?->technical_review_expires_at)->format('Y-m-d'))" required />
                                <x-input-error :messages="$errors->get('motorcycle_technical_review_expires_at')" class="mt-2" />
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <div>
                                <x-input-label for="ownership_card_photo" :value="__('Foto tarjeta de propiedad')" />
                                <input id="ownership_card_photo" name="ownership_card_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" />
                                @if ($motorcycle?->ownershipCardFile)
                                    <a href="{{ Storage::disk($motorcycle->ownershipCardFile->disk)->url($motorcycle->ownershipCardFile->path) }}" target="_blank" class="mt-2 inline-block text-xs text-indigo-600">
                                        Ver archivo actual
                                    </a>
                                @endif
                                <x-input-error :messages="$errors->get('ownership_card_photo')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="soat_photo" :value="__('Foto SOAT')" />
                                <input id="soat_photo" name="soat_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" />
                                @if ($motorcycle?->soatFile)
                                    <a href="{{ Storage::disk($motorcycle->soatFile->disk)->url($motorcycle->soatFile->path) }}" target="_blank" class="mt-2 inline-block text-xs text-indigo-600">
                                        Ver archivo actual
                                    </a>
                                @endif
                                <x-input-error :messages="$errors->get('soat_photo')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="technical_review_photo" :value="__('Foto tecnomecanica')" />
                                <input id="technical_review_photo" name="technical_review_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" />
                                @if ($motorcycle?->technicalReviewFile)
                                    <a href="{{ Storage::disk($motorcycle->technicalReviewFile->disk)->url($motorcycle->technicalReviewFile->path) }}" target="_blank" class="mt-2 inline-block text-xs text-indigo-600">
                                        Ver archivo actual
                                    </a>
                                @endif
                                <x-input-error :messages="$errors->get('technical_review_photo')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                            <button type="button" class="text-sm text-gray-600 hover:text-gray-900" @click="showMotorcycleModal = false">
                                Cancelar
                            </button>
                            <x-primary-button>Guardar datos del vehiculo</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

