<x-app-layout>
    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <div class="text-sm text-gray-500">Patrullaje / Turno</div>
                    <h1 class="text-2xl font-semibold text-gray-800">{{ $shift->user?->name }}</h1>
                    <p class="text-sm text-gray-500">
                        Inicio {{ $shift->started_at?->format('Y-m-d H:i') }} Â·
                        {{ $shift->isOpen() ? 'Turno abierto' : 'Turno cerrado' }}
                    </p>
                </div>
                <a href="{{ route('patrol.shifts.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Volver
                </a>
            </div>

            @if (session('status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('shift'))
                <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first('shift') }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[1.4fr,0.9fr]">
                <div class="space-y-6">
                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-800">Visitas del turno</h2>
                            <div class="text-sm text-gray-500">{{ $shift->visits->count() }} registradas</div>
                        </div>
                        <div class="mt-4 space-y-4">
                            @forelse ($shift->visits as $visit)
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $visit->post?->name }}</div>
                                            <div class="mt-2 text-xs text-gray-500">
                                                Revistas de guardas: {{ $visit->guardReviewCount() }} / {{ $visit->requiredGuardReviewCount() }}
                                            </div>
                                            <div class="text-xs text-gray-500">{{ $visit->post?->client?->name }} Â· {{ $visit->arrived_at?->format('Y-m-d H:i') }}</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            @unless ($visit->hasRequiredGuardReviews())
                                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                    Falta revista obligatoria
                                                </span>
                                            @endunless
                                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $visit->isClosed() ? 'bg-gray-100 text-gray-700' : 'bg-emerald-100 text-emerald-700' }}">
                                                {{ $visit->isClosed() ? 'Cerrada' : 'En curso' }}
                                            </span>
                                            <a href="{{ route('patrol.visits.show', $visit) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Abrir visita</a>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                                    Aun no hay visitas registradas en este turno.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    @if ($shift->isOpen())
                        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <h2 class="text-base font-semibold text-gray-800">Registrar llegada a puesto</h2>
                            <form method="POST" action="{{ route('patrol.visits.store', $shift) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <x-input-label for="post_id" :value="__('Puesto')" />
                                    <select id="post_id" name="post_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                                        <option value="">Seleccione</option>
                                        @foreach ($posts as $post)
                                            <option value="{{ $post->id }}" @selected(old('post_id') == $post->id)>
                                                {{ $post->name }} Â· {{ $post->client?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('post_id')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="general_notes" :value="__('Observaciones iniciales')" />
                                    <textarea id="general_notes" name="general_notes" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('general_notes') }}</textarea>
                                    <x-input-error :messages="$errors->get('general_notes')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="vulnerabilities" :value="__('Vulnerabilidades detectadas')" />
                                    <textarea id="vulnerabilities" name="vulnerabilities" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('vulnerabilities') }}</textarea>
                                    <x-input-error :messages="$errors->get('vulnerabilities')" class="mt-2" />
                                </div>
                                <input type="hidden" id="visit_latitude" name="latitude" value="{{ old('latitude') }}">
                                <input type="hidden" id="visit_longitude" name="longitude" value="{{ old('longitude') }}">
                                <x-primary-button>Registrar visita</x-primary-button>
                            </form>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <h2 class="text-base font-semibold text-gray-800">Cerrar turno</h2>
                            <form method="POST" action="{{ route('patrol.shifts.close', $shift) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <x-input-label for="end_odometer" :value="__('Kilometraje final')" />
                                    <x-text-input id="end_odometer" name="end_odometer" type="number" min="0" class="mt-1 block w-full" :value="old('end_odometer')" />
                                    <x-input-error :messages="$errors->get('end_odometer')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="end_odometer_photo" :value="__('Foto kilometraje final')" />
                                    <input id="end_odometer_photo" name="end_odometer_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" />
                                    <x-input-error :messages="$errors->get('end_odometer_photo')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="closing_notes" :value="__('Observaciones de cierre')" />
                                    <textarea id="closing_notes" name="closing_notes" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('closing_notes') }}</textarea>
                                    <x-input-error :messages="$errors->get('closing_notes')" class="mt-2" />
                                </div>
                                <input type="hidden" id="end_latitude" name="end_latitude" value="{{ old('end_latitude') }}">
                                <input type="hidden" id="end_longitude" name="end_longitude" value="{{ old('end_longitude') }}">
                                <button type="submit" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                                    Cerrar turno
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <h2 class="text-base font-semibold text-gray-800">Cierre del turno</h2>
                            <div class="mt-4 space-y-2 text-sm text-gray-700">
                                <div><span class="font-medium">Hora fin:</span> {{ $shift->closed_at?->format('Y-m-d H:i') }}</div>
                                <div><span class="font-medium">Kilometraje final:</span> {{ $shift->end_odometer ? number_format($shift->end_odometer, 0, ',', '.') : 'N/A' }}</div>
                                <div><span class="font-medium">Observaciones:</span> {{ $shift->closing_notes ?: 'Sin observaciones' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-800">Tracking</h2>
                        <div class="mt-3 text-sm text-gray-600">
                            El sistema registrara ubicacion cada 30 segundos mientras el turno permanezca abierto y esta pantalla siga activa.
                        </div>
                        <div id="tracking_status" class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-xs text-gray-500">
                            Esperando ubicacion...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@if ($shift->isOpen())
    @push('scripts')
        <script>
            const trackingStatus = document.getElementById('tracking_status');
            const csrfToken = @json(csrf_token());
            const pingUrl = @json(route('patrol.shifts.locations.store', $shift));

            const assignCurrentLocation = (latInputId, lngInputId) => {
                if (!navigator.geolocation) {
                    return;
                }

                navigator.geolocation.getCurrentPosition((position) => {
                    const latInput = document.getElementById(latInputId);
                    const lngInput = document.getElementById(lngInputId);
                    if (latInput) latInput.value = position.coords.latitude;
                    if (lngInput) lngInput.value = position.coords.longitude;
                });
            };

            const sendLocationPing = () => {
                if (!navigator.geolocation) {
                    trackingStatus.textContent = 'Geolocalizacion no disponible en este navegador.';
                    return;
                }

                navigator.geolocation.getCurrentPosition((position) => {
                    fetch(pingUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude,
                            accuracy: position.coords.accuracy,
                            recorded_at: new Date().toISOString(),
                        }),
                    }).then((response) => {
                        if (!response.ok) {
                            throw new Error('No se pudo registrar la ubicacion');
                        }
                        trackingStatus.textContent = 'Ultima ubicacion registrada: ' + new Date().toLocaleString();
                    }).catch(() => {
                        trackingStatus.textContent = 'No se pudo registrar la ubicacion.';
                    });
                }, () => {
                    trackingStatus.textContent = 'Permiso de ubicacion denegado o no disponible.';
                });
            };

            assignCurrentLocation('visit_latitude', 'visit_longitude');
            assignCurrentLocation('end_latitude', 'end_longitude');
            sendLocationPing();
            window.setInterval(sendLocationPing, 30000);
        </script>
    @endpush
@endif



