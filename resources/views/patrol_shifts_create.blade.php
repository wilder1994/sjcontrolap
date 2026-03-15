@php
    $supervisorDefinitions = \App\Models\PatrolShift::supervisorChecklistDefinitions();
    $motorcycleDefinitions = \App\Models\PatrolShift::motorcycleChecklistDefinitions();
    $initialSupervisorChecklist = collect($supervisorDefinitions)
        ->keys()
        ->mapWithKeys(fn ($key) => [$key => old("supervisor_checklist.$key", false)])
        ->all();
    $initialMotorcycleChecklist = collect($motorcycleDefinitions)
        ->keys()
        ->mapWithKeys(fn ($key) => [$key => old("motorcycle_daily_checklist.$key", false)])
        ->all();
    $shouldOpenSupervisorModal = $errors->hasAny(
        collect($supervisorDefinitions)->keys()->map(fn ($key) => "supervisor_checklist.$key")->all()
    );
    $shouldOpenMotorcycleChecklistModal = $errors->hasAny(
        collect($motorcycleDefinitions)->keys()->map(fn ($key) => "motorcycle_daily_checklist.$key")->all()
    );
@endphp

<x-app-layout>
    <div
        class="py-10"
        x-data="{
            showSupervisorModal: @js($shouldOpenSupervisorModal),
            showMotorcycleChecklistModal: @js($shouldOpenMotorcycleChecklistModal),
            supervisorChecklist: @js($initialSupervisorChecklist),
            motorcycleChecklist: @js($initialMotorcycleChecklist),
            supervisorComplete() {
                return Object.values(this.supervisorChecklist).every(Boolean);
            },
            motorcycleComplete() {
                return Object.values(this.motorcycleChecklist).every(Boolean);
            },
        }"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-800">Iniciar turno de patrulla</h1>
                <p class="text-sm text-gray-500">Revise el vehiculo asignado y complete los checklists diarios del turno.</p>
            </div>

            <form method="POST" action="{{ route('patrol.shifts.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-800">Vehiculo asignado</h2>
                            <p class="text-sm text-gray-500">El perfil maestro se administra desde el boton Datos de vehiculo.</p>
                        </div>
                        <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-medium text-sky-700">
                            {{ $motorcycle->plate }}
                        </span>
                    </div>

                    <div class="mt-4 grid gap-4 md:grid-cols-4">
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Marca</div>
                            <div class="mt-1 text-sm text-gray-800">{{ trim(($motorcycle->brand ?? '') . ' ' . ($motorcycle->line ?? '')) ?: 'Sin dato' }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Modelo</div>
                            <div class="mt-1 text-sm text-gray-800">{{ $motorcycle->model ?: 'Sin dato' }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">SOAT</div>
                            <div class="mt-1 text-sm text-gray-800">{{ optional($motorcycle->soat_expires_at)->format('Y-m-d') ?? 'Sin dato' }}</div>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tecnomecanica</div>
                            <div class="mt-1 text-sm text-gray-800">{{ optional($motorcycle->technical_review_expires_at)->format('Y-m-d') ?? 'Sin dato' }}</div>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-gray-200 p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-800">Checklist obligatorio del supervisor</h3>
                                    <p class="mt-1 text-xs text-gray-500">Debe completarse antes de iniciar el turno.</p>
                                </div>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="supervisorComplete() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    x-text="supervisorComplete() ? 'Completo' : 'Pendiente'"
                                ></span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                    <span x-text="`${Object.values(supervisorChecklist).filter(Boolean).length} / {{ count($supervisorDefinitions) }} items completos`"></span>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex w-full items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-700 hover:bg-indigo-100"
                                    @click="showSupervisorModal = true"
                                >
                                    Abrir checklist del supervisor
                                </button>
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200 p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-800">Checklist diario de motocicleta</h3>
                                    <p class="mt-1 text-xs text-gray-500">Debe completarse antes de iniciar el turno.</p>
                                </div>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="motorcycleComplete() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    x-text="motorcycleComplete() ? 'Completo' : 'Pendiente'"
                                ></span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                    <span x-text="`${Object.values(motorcycleChecklist).filter(Boolean).length} / {{ count($motorcycleDefinitions) }} items completos`"></span>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex w-full items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-700 hover:bg-indigo-100"
                                    @click="showMotorcycleChecklistModal = true"
                                >
                                    Abrir checklist de motocicleta
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 md:grid-cols-3">
                        <div>
                            <x-input-label for="start_odometer" :value="__('Kilometraje inicial')" />
                            <x-text-input id="start_odometer" name="start_odometer" type="number" min="0" class="mt-1 block w-full" :value="old('start_odometer')" required />
                            <x-input-error :messages="$errors->get('start_odometer')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="last_maintenance_odometer" :value="__('Kilometraje ultimo mantenimiento')" />
                            <x-text-input id="last_maintenance_odometer" name="last_maintenance_odometer" type="number" min="0" class="mt-1 block w-full" :value="old('last_maintenance_odometer')" />
                            <x-input-error :messages="$errors->get('last_maintenance_odometer')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="odometer_photo" :value="__('Foto del kilometraje')" />
                            <input id="odometer_photo" name="odometer_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" required />
                            <x-input-error :messages="$errors->get('odometer_photo')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="handover_notes" :value="__('Observaciones de recibo')" />
                        <textarea id="handover_notes" name="handover_notes" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('handover_notes') }}</textarea>
                        <x-input-error :messages="$errors->get('handover_notes')" class="mt-2" />
                    </div>
                </div>

                <input type="hidden" id="start_latitude" name="start_latitude" value="{{ old('start_latitude') }}">
                <input type="hidden" id="start_longitude" name="start_longitude" value="{{ old('start_longitude') }}">

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('patrol.shifts.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
                    <x-primary-button x-bind:disabled="!supervisorComplete() || !motorcycleComplete()" x-bind:class="{ 'opacity-50 cursor-not-allowed': !supervisorComplete() || !motorcycleComplete() }">
                        Iniciar turno
                    </x-primary-button>
                </div>

                <div
                    x-cloak
                    x-show="showSupervisorModal"
                    x-transition.opacity
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/50 p-4"
                    @click.self="showSupervisorModal = false"
                >
                    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Checklist obligatorio del supervisor</h2>
                                <p class="text-sm text-gray-500">Complete todos los puntos antes de iniciar el turno.</p>
                            </div>
                            <button type="button" class="text-sm text-gray-500 hover:text-gray-700" @click="showSupervisorModal = false">
                                Cerrar
                            </button>
                        </div>

                        <div class="space-y-3 px-6 py-6">
                            @foreach ($supervisorDefinitions as $key => $label)
                                <div>
                                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            name="supervisor_checklist[{{ $key }}]"
                                            value="1"
                                            class="mt-1 rounded border-gray-300 text-indigo-600"
                                            :checked="supervisorChecklist['{{ $key }}']"
                                            @change="supervisorChecklist['{{ $key }}'] = $event.target.checked"
                                        >
                                        <span>{{ $label }}</span>
                                    </label>
                                    <x-input-error :messages="$errors->get("supervisor_checklist.$key")" class="mt-2" />
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-100 px-6 py-4">
                            <div class="text-sm text-gray-500">
                                <span x-text="`${Object.values(supervisorChecklist).filter(Boolean).length} / {{ count($supervisorDefinitions) }} completos`"></span>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                                @click="showSupervisorModal = false"
                            >
                                Confirmar checklist
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    x-cloak
                    x-show="showMotorcycleChecklistModal"
                    x-transition.opacity
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/50 p-4"
                    @click.self="showMotorcycleChecklistModal = false"
                >
                    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Checklist diario de motocicleta</h2>
                                <p class="text-sm text-gray-500">Complete todos los puntos antes de iniciar el turno.</p>
                            </div>
                            <button type="button" class="text-sm text-gray-500 hover:text-gray-700" @click="showMotorcycleChecklistModal = false">
                                Cerrar
                            </button>
                        </div>

                        <div class="space-y-3 px-6 py-6">
                            @foreach ($motorcycleDefinitions as $key => $label)
                                <div>
                                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            name="motorcycle_daily_checklist[{{ $key }}]"
                                            value="1"
                                            class="mt-1 rounded border-gray-300 text-indigo-600"
                                            :checked="motorcycleChecklist['{{ $key }}']"
                                            @change="motorcycleChecklist['{{ $key }}'] = $event.target.checked"
                                        >
                                        <span>{{ $label }}</span>
                                    </label>
                                    <x-input-error :messages="$errors->get("motorcycle_daily_checklist.$key")" class="mt-2" />
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-100 px-6 py-4">
                            <div class="text-sm text-gray-500">
                                <span x-text="`${Object.values(motorcycleChecklist).filter(Boolean).length} / {{ count($motorcycleDefinitions) }} completos`"></span>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                                @click="showMotorcycleChecklistModal = false"
                            >
                                Confirmar checklist
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script>
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition((position) => {
                document.getElementById('start_latitude').value = position.coords.latitude;
                document.getElementById('start_longitude').value = position.coords.longitude;
            });
        }
    </script>
@endpush
