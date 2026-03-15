@php
    $selectedGuardWorker = collect($workers)->firstWhere('id', (int) old('worker_id'));
@endphp

<x-app-layout>
    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <div class="text-sm text-gray-500">Patrullaje / Visita</div>
                    <h1 class="text-2xl font-semibold text-gray-800">{{ $visit->post?->name }}</h1>
                    <p class="text-sm text-gray-500">{{ $visit->post?->client?->name }} Â· llegada {{ $visit->arrived_at?->format('Y-m-d H:i') }}</p>
                </div>
                <a href="{{ route('patrol.shifts.show', $visit->shift) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Volver al turno
                </a>
            </div>

            @if (session('status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('guard_reviews'))
                <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    {{ $errors->first('guard_reviews') }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[1.15fr,0.85fr]">
                <div class="space-y-6">
                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-800">Revista obligatoria de guardas</h2>
                            <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-700">
                                {{ $visit->guardReviews->count() }} / {{ $visit->requiredGuardReviewCount() }} registradas
                            </span>
                        </div>

                        @if (! $visit->hasRequiredGuardReviews())
                            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                Faltan {{ $visit->missingGuardReviewCount() }} revista(s) obligatoria(s) para cerrar esta visita.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('patrol.guard_reviews.store', $visit) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <x-input-label :value="__('Nombre del supervisor')" />
                                    <div class="mt-1 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                        {{ $visit->shift->user?->name ?: 'Supervisor sin nombre' }}
                                    </div>
                                </div>
                                <div>
                                    <x-input-label :value="__('Cedula del supervisor')" />
                                    <div class="mt-1 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                        {{ $visit->shift->supervisor_document ?: 'Sin cedula registrada en el turno' }}
                                    </div>
                                </div>
                                <div>
                                    <x-input-label for="worker_id" :value="__('Guarda asignado')" />
                                    <select id="worker_id" name="worker_id" onchange="document.getElementById('guard_document_display').textContent = this.options[this.selectedIndex] ? (this.options[this.selectedIndex].getAttribute('data-document') || 'Seleccione un guarda') : 'Seleccione un guarda';" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                                        <option value="">Seleccione</option>
                                        @foreach ($workers as $worker)
                                            <option value="{{ $worker->id }}" data-name="{{ $worker->name }}" data-document="{{ $worker->document }}" @selected(old('worker_id') == $worker->id)>
                                                {{ $worker->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Cedula del guarda')" />
                                    <div id="guard_document_display" class="mt-1 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ old('guard_document', $selectedGuardWorker?->document) ?: 'Seleccione un guarda' }}</div>
                                    <p class="mt-2 text-xs text-gray-500">Se completa automaticamente al seleccionar el guarda.</p>
                                </div>
                            </div>
                            <div>
                                <x-input-label for="remarks" :value="__('Observaciones')" />
                                <textarea id="remarks" name="remarks" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('remarks') }}</textarea>
                                <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="guard_photo" :value="__('Foto del guarda')" />
                                <input id="guard_photo" name="guard_photo" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 text-sm" required />
                                <x-input-error :messages="$errors->get('guard_photo')" class="mt-2" />
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="mb-2 text-sm font-medium text-gray-800">Firma del guarda</div>
                                    <canvas id="guard_signature_canvas" width="500" height="220" class="w-full rounded border border-dashed border-gray-300 bg-white" style="touch-action: none; cursor: crosshair; min-height: 220px;" data-input-target="guard_signature_data"></canvas>
                                    <input type="hidden" id="guard_signature_data" name="guard_signature_data" value="{{ old('guard_signature_data') }}">
                                    <x-input-error :messages="$errors->get('guard_signature_data')" class="mt-2" />
                                    <button type="button" data-clear-signature="guard_signature_canvas" class="mt-3 text-xs font-medium text-gray-500 hover:text-gray-700">Limpiar firma</button>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="mb-2 text-sm font-medium text-gray-800">Firma del supervisor</div>
                                    <canvas id="supervisor_signature_canvas" width="500" height="220" class="w-full rounded border border-dashed border-gray-300 bg-white" style="touch-action: none; cursor: crosshair; min-height: 220px;" data-input-target="supervisor_signature_data"></canvas>
                                    <input type="hidden" id="supervisor_signature_data" name="supervisor_signature_data" value="{{ old('supervisor_signature_data') }}">
                                    <x-input-error :messages="$errors->get('supervisor_signature_data')" class="mt-2" />
                                    <button type="button" data-clear-signature="supervisor_signature_canvas" class="mt-3 text-xs font-medium text-gray-500 hover:text-gray-700">Limpiar firma</button>
                                </div>
                            </div>

                            <x-primary-button>Guardar revista del guarda</x-primary-button>
                        </form>

                        <div class="mt-6 space-y-4">
                            @forelse ($visit->guardReviews as $review)
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $review->guard_name }}</div>
                                            <div class="text-xs text-gray-500">CC {{ $review->guard_document }} Â· {{ $review->reviewed_at?->format('Y-m-d H:i') }}</div>
                                            @if ($review->remarks)
                                                <div class="mt-2 text-sm text-gray-600">{{ $review->remarks }}</div>
                                            @endif
                                        </div>
                                        @if ($review->guardPhoto)
                                            <a href="{{ Storage::disk($review->guardPhoto->disk)->url($review->guardPhoto->path) }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800">
                                                Ver foto
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                                    Esta visita aun no tiene revistas de guardas registradas.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-800">Revistas de armamento</h2>
                            <a href="{{ route('patrol.weapon_reviews.create', $visit) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                Nueva revista
                            </a>
                        </div>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            @foreach ($weapons as $weapon)
                                <a href="{{ route('patrol.weapon_reviews.create', ['visit' => $visit, 'weapon_id' => $weapon->id]) }}" class="rounded-lg border border-gray-200 px-4 py-3 text-sm text-gray-700 transition hover:border-indigo-200 hover:bg-indigo-50">
                                    <div class="font-medium text-gray-900">{{ $weapon->internal_code }} Â· {{ $weapon->serial_number }}</div>
                                    <div class="text-xs text-gray-500">{{ $weapon->weapon_type }} Â· {{ $weapon->brand }}</div>
                                </a>
                            @endforeach
                        </div>

                        <div class="mt-6 space-y-4">
                            @forelse ($visit->weaponReviews as $review)
                                @php($cleaningPhoto = $review->photos->firstWhere('description', 'cleaning_evidence'))
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">
                                                {{ $review->weapon_snapshot['internal_code'] ?? $review->weapon?->internal_code }} Â·
                                                {{ $review->weapon_snapshot['serial_number'] ?? $review->weapon?->serial_number }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ $review->reviewed_at?->format('Y-m-d H:i') }}
                                                @if ($review->worker)
                                                    Â· Guarda: {{ $review->worker->name }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-right text-xs text-gray-500">
                                            <div>Revista: {{ $resultOptions[$review->review_status] ?? $review->review_status }}</div>
                                            <div>Aseo: {{ $resultOptions[$review->cleaning_status] ?? $review->cleaning_status }}</div>
                                        </div>
                                    </div>
                                    @if ($review->findings)
                                        <div class="mt-3 text-sm text-gray-600">
                                            <span class="font-medium text-gray-700">Hallazgos:</span> {{ $review->findings }}
                                        </div>
                                    @endif
                                    @if ($review->recommendations)
                                        <div class="mt-2 text-sm text-gray-600">
                                            <span class="font-medium text-gray-700">Acciones:</span> {{ $review->recommendations }}
                                        </div>
                                    @endif
                                    @if ($cleaningPhoto?->file)
                                        <div class="mt-3">
                                            <a href="{{ Storage::disk($cleaningPhoto->file->disk)->url($cleaningPhoto->file->path) }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800">
                                                Ver evidencia del aseo
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                                    Aun no hay revistas de armamento registradas en esta visita.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-800">Actividades del plan de trabajo</h2>
                            <span class="text-xs text-gray-500">Periodo actual {{ $currentPeriod }}</span>
                        </div>

                        <form method="POST" action="{{ route('patrol.tasks.store', $visit) }}" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <x-input-label for="task_type" :value="__('Actividad')" />
                                    <select id="task_type" name="task_type" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                                        <option value="">Seleccione</option>
                                        @foreach ($genericTaskDefinitions as $type => $definition)
                                            <option value="{{ $type }}" @selected(old('task_type') === $type)>{{ $definition['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('task_type')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="status" :value="__('Resultado')" />
                                    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        <option value="">Seleccione</option>
                                        @foreach ($resultOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                                </div>
                                <div id="task_worker_shell" class="hidden">
                                    <x-input-label for="task_worker_id" :value="__('Guarda asociado')" />
                                    <select id="task_worker_id" name="worker_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        <option value="">Seleccione</option>
                                        @foreach ($workers as $worker)
                                            <option value="{{ $worker->id }}" @selected(old('worker_id') == $worker->id)>{{ $worker->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                                </div>
                                <div id="task_weapon_shell" class="hidden">
                                    <x-input-label for="task_weapon_id" :value="__('Arma asociada')" />
                                    <select id="task_weapon_id" name="weapon_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        <option value="">Seleccione</option>
                                        @foreach ($weapons as $weapon)
                                            <option value="{{ $weapon->id }}" @selected(old('weapon_id') == $weapon->id)>
                                                {{ $weapon->internal_code }} Â· {{ $weapon->serial_number }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('weapon_id')" class="mt-2" />
                                </div>
                            </div>

                            <div class="rounded-lg border border-gray-200 p-4">
                                <div class="text-sm font-medium text-gray-800">Checklist de la actividad</div>
                                <div id="task_questions_container" class="mt-3 space-y-3 text-sm text-gray-700"></div>
                            </div>

                            <div>
                                <x-input-label for="findings" :value="__('Hallazgos')" />
                                <textarea id="findings" name="findings" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('findings') }}</textarea>
                                <x-input-error :messages="$errors->get('findings')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="recommendations" :value="__('Recomendaciones / acciones')" />
                                <textarea id="recommendations" name="recommendations" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('recommendations') }}</textarea>
                                <x-input-error :messages="$errors->get('recommendations')" class="mt-2" />
                            </div>

                            <x-primary-button>Registrar actividad</x-primary-button>
                        </form>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-800">Estado del mes</h2>
                        <div class="mt-4 space-y-3">
                            @foreach ($taskDefinitions as $type => $definition)
                                @php($completed = $periodTasks->has($type))
                                <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3">
                                    <div>
                                        <div class="text-sm font-medium text-gray-800">{{ $definition['label'] }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $definition['frequency'] === \App\Models\PatrolVisitTask::FREQUENCY_MONTHLY ? 'Mensual' : 'Eventual' }}
                                        </div>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $completed ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $completed ? 'Registrada' : 'Pendiente' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-gray-800">Historial de actividades</h2>
                            @if (!$visit->isClosed())
                                <form method="POST" action="{{ route('patrol.visits.close', $visit) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm font-medium text-gray-700 hover:text-gray-900" @disabled(! $visit->hasRequiredGuardReviews())>
                                        Cerrar visita
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="mt-4 space-y-4">
                            @forelse ($visit->tasks as $task)
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $taskDefinitions[$task->task_type]['label'] ?? $task->task_type }}</div>
                                            <div class="text-xs text-gray-500">{{ $task->completed_at?->format('Y-m-d H:i') }}</div>
                                        </div>
                                        @if ($task->status)
                                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                {{ $resultOptions[$task->status] ?? $task->status }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($task->worker || $task->weapon)
                                        <div class="mt-2 text-xs text-gray-500">
                                            @if ($task->worker)
                                                Guarda: {{ $task->worker->name }}
                                            @endif
                                            @if ($task->weapon)
                                                {{ $task->worker ? ' Â· ' : '' }}Arma: {{ $task->weapon->internal_code }} / {{ $task->weapon->serial_number }}
                                            @endif
                                        </div>
                                    @endif
                                    @if ($task->checklist_answers)
                                        <div class="mt-3 space-y-1 text-sm text-gray-600">
                                            @foreach ($task->checklist_answers as $answerKey => $answerValue)
                                                <div>
                                                    <span class="font-medium text-gray-700">{{ $taskDefinitions[$task->task_type]['questions'][$answerKey] ?? $answerKey }}:</span>
                                                    {{ $resultOptions[$answerValue] ?? $answerValue }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($task->findings)
                                        <div class="mt-3 text-sm text-gray-600">
                                            <span class="font-medium text-gray-700">Hallazgos:</span> {{ $task->findings }}
                                        </div>
                                    @endif
                                    @if ($task->recommendations)
                                        <div class="mt-2 text-sm text-gray-600">
                                            <span class="font-medium text-gray-700">Acciones:</span> {{ $task->recommendations }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                                    Aun no hay actividades registradas en esta visita.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script>
        (() => {
            // Signature pad logic moved to resources/js/app.js.

            const workerSelect = document.getElementById('worker_id');
            const guardDocumentDisplay = document.getElementById('guard_document_display');
            const syncGuardDocument = () => {
                if (!workerSelect || !guardDocumentDisplay) {
                    return;
                }
                const option = workerSelect.options[workerSelect.selectedIndex];
                const documentValue = option ? (option.getAttribute('data-document') || '') : '';
                guardDocumentDisplay.textContent = documentValue || 'Seleccione un guarda';
            };
            workerSelect?.addEventListener('change', syncGuardDocument);
            workerSelect?.addEventListener('input', syncGuardDocument);
            syncGuardDocument();

            const taskDefinitions = @json($genericTaskDefinitions);
            const resultOptions = @json($resultOptions);
            const taskTypeSelect = document.getElementById('task_type');
            const taskWorkerShell = document.getElementById('task_worker_shell');
            const taskWeaponShell = document.getElementById('task_weapon_shell');
            const taskQuestionsContainer = document.getElementById('task_questions_container');

            const buildTaskQuestions = () => {
                if (!taskTypeSelect || !taskWorkerShell || !taskWeaponShell || !taskQuestionsContainer) {
                    return;
                }

                const type = taskTypeSelect.value;
                const definition = taskDefinitions[type];
                taskQuestionsContainer.innerHTML = '';

                taskWorkerShell.classList.toggle('hidden', !definition || definition.scope !== 'guard');
                taskWeaponShell.classList.toggle('hidden', !definition || definition.scope !== 'weapon');

                if (!definition || !definition.questions) {
                    return;
                }

                Object.entries(definition.questions).forEach(([key, label]) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'grid gap-2 md:grid-cols-[1fr,220px] md:items-center';

                    const title = document.createElement('div');
                    title.className = 'text-sm text-gray-700';
                    title.textContent = label;

                    const select = document.createElement('select');
                    select.name = `checklist_answers[${key}]`;
                    select.className = 'block w-full rounded-md border-gray-300 text-sm';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = 'Seleccione';
                    select.appendChild(placeholder);

                    Object.entries(resultOptions).forEach(([value, resultLabel]) => {
                        const option = document.createElement('option');
                        option.value = value;
                        option.textContent = resultLabel;
                        select.appendChild(option);
                    });

                    wrapper.appendChild(title);
                    wrapper.appendChild(select);
                    taskQuestionsContainer.appendChild(wrapper);
                });
            };

            taskTypeSelect?.addEventListener('change', buildTaskQuestions);
            buildTaskQuestions();
        })();
    </script>
@endpush




