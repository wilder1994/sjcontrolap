<x-app-layout>
    <div class="py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <div class="text-sm text-gray-500">Patrullaje / Visita / Revista de armamento</div>
                    <h1 class="text-2xl font-semibold text-gray-800">{{ $visit->post?->name }}</h1>
                    <p class="text-sm text-gray-500">{{ $visit->post?->client?->name }} · {{ $visit->arrived_at?->format('Y-m-d H:i') }}</p>
                </div>
                <a href="{{ route('patrol.visits.show', $visit) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Volver a la visita
                </a>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-gray-800">Seleccionar arma</h2>
                <form method="GET" action="{{ route('patrol.weapon_reviews.create', $visit) }}" class="mt-4 grid gap-4 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <x-input-label for="weapon_id" :value="__('Arma')" />
                        <select id="weapon_id" name="weapon_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm" onchange="this.form.submit()">
                            <option value="">Seleccione</option>
                            @foreach ($weapons as $weapon)
                                <option value="{{ $weapon->id }}" @selected(request('weapon_id') == $weapon->id)>
                                    {{ $weapon->internal_code }} · {{ $weapon->serial_number }} · {{ $weapon->weapon_type }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            Cargar
                        </button>
                    </div>
                </form>
            </div>

            @if ($selectedWeapon)
                <form method="POST" action="{{ route('patrol.weapon_reviews.store', $visit) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <input type="hidden" name="weapon_id" value="{{ $selectedWeapon->id }}">

                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        Esta revista exige 7 evidencias nuevas: 4 fotos del arma, impronta, permiso y evidencia del aseo. Se guardan como historico de la visita y no reemplazan las fotos maestras del arma.
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-800">Contexto de la revista</h2>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <x-input-label for="worker_id" :value="__('Guarda asociado')" />
                                <select id="worker_id" name="worker_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    <option value="">Seleccione</option>
                                    @foreach ($workers as $worker)
                                        <option value="{{ $worker->id }}" @selected(old('worker_id', $selectedWorkerId) == $worker->id)>
                                            {{ $worker->name }}{{ $worker->document ? ' · ' . $worker->document : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="guard_review_id" :value="__('Revista de guarda asociada')" />
                                <select id="guard_review_id" name="guard_review_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    <option value="">Seleccione</option>
                                    @foreach ($guardReviews as $review)
                                        <option value="{{ $review->id }}" @selected(old('guard_review_id', $selectedGuardReviewId) == $review->id)>
                                            {{ $review->guard_name }} · {{ $review->reviewed_at?->format('Y-m-d H:i') }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('guard_review_id')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="review_status" :value="__('Resultado de la revista')" />
                                <select id="review_status" name="review_status" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                                    <option value="">Seleccione</option>
                                    @foreach ($resultOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('review_status') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('review_status')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="cleaning_status" :value="__('Resultado del aseo')" />
                                <select id="cleaning_status" name="cleaning_status" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                                    <option value="">Seleccione</option>
                                    @foreach ($resultOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('cleaning_status') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('cleaning_status')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @include('weapons.partials.form', [
                                'weapon' => $selectedWeapon,
                                'photoPreviewSourceWeapon' => null,
                                'ownershipTypes' => $ownershipTypes,
                                'showInternalCode' => true,
                                'requirePermitPhoto' => true,
                                'cancelUrl' => route('patrol.visits.show', $visit),
                                'submitLabel' => __('Guardar revista'),
                                'hideFormActions' => true,
                            ])
                            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                                <div>
                                    <x-input-label for="findings" :value="__('Hallazgos')" />
                                    <textarea id="findings" name="findings" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('findings') }}</textarea>
                                    <x-input-error :messages="$errors->get('findings')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="recommendations" :value="__('Recomendaciones / acciones')" />
                                    <textarea id="recommendations" name="recommendations" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('recommendations') }}</textarea>
                                    <x-input-error :messages="$errors->get('recommendations')" class="mt-2" />
                                </div>
                                <div class="md:col-span-2">
                                    <x-input-label for="cleaning_photo" :value="__('Foto evidencia del aseo')" />
                                    <input id="cleaning_photo" name="cleaning_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" required />
                                    <x-input-error :messages="$errors->get('cleaning_photo')" class="mt-2" />
                                </div>
                                <div class="md:col-span-2 flex justify-end gap-2">
                                    <a href="{{ route('patrol.visits.show', $visit) }}" class="text-sm text-gray-600 hover:text-gray-900">
                                        Cancelar
                                    </a>
                                    <x-primary-button>
                                        Guardar revista
                                    </x-primary-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500 shadow-sm">
                    Selecciona un arma para cargar la revista y el aseo de armamento.
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
