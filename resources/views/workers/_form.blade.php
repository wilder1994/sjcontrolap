@php
    $worker = $worker ?? null;
    $selectedClientId = old('client_id', $worker->client_id ?? null);
    $selectedRole = old('role', $worker->role ?? null);
    $activeAssignment = $worker->activePostAssignment ?? null;
    $selectedPostId = old('assigned_post_id', $activeAssignment?->post_id);
@endphp

<div
    class="grid grid-cols-1 gap-4 md:grid-cols-2"
    x-data="{
        role: @js((string) ($selectedRole ?? '')),
        isOperational() {
            return ['{{ \App\Models\Worker::ROLE_GUARDA }}', '{{ \App\Models\Worker::ROLE_OMT }}'].includes(this.role);
        }
    }"
>
    <div class="md:col-span-2">
        <x-input-label for="client_id" :value="__('Cliente')" />
        <select id="client_id" name="client_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
            <option value="">{{ __('Seleccione') }}</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected((string) $selectedClientId === (string) $client->id)>
                    {{ $client->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="name" :value="__('Nombre')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" value="{{ old('name', $worker->name ?? '') }}" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="document" :value="__('Cédula')" />
        <x-text-input id="document" name="document" type="text" class="mt-1 block w-full" value="{{ old('document', $worker->document ?? '') }}" />
        <x-input-error :messages="$errors->get('document')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="role" :value="__('Rol')" />
        <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 text-sm" x-model="role" required>
            <option value="">{{ __('Seleccione') }}</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected((string) $selectedRole === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="responsible_user_id" :value="__('Responsable')" />
        <select id="responsible_user_id" name="responsible_user_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            <option value="">{{ __('Sin responsable') }}</option>
            @foreach ($responsibles as $responsible)
                <option value="{{ $responsible->id }}" @selected(old('responsible_user_id', $worker->responsible_user_id ?? null) == $responsible->id)>
                    {{ $responsible->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('responsible_user_id')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="notes" :value="__('Notas')" />
        <textarea id="notes" name="notes" class="mt-1 block w-full rounded-md border-gray-300 text-sm" rows="3">{{ old('notes', $worker->notes ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="md:col-span-2 rounded-lg border border-gray-200 p-4" x-show="isOperational()">
        <div>
            <h3 class="text-sm font-semibold text-gray-900">{{ __('Asignación operativa a puesto') }}</h3>
            <p class="mt-1 text-sm text-gray-600">{{ __('Aplica para trabajadores con rol Guarda u OMT.') }}</p>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <x-input-label for="assigned_post_id" :value="__('Puesto asignado')" />
                <select id="assigned_post_id" name="assigned_post_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <option value="">{{ __('Sin asignación activa') }}</option>
                    @foreach ($posts as $post)
                        <option
                            value="{{ $post->id }}"
                            @selected((string) $selectedPostId === (string) $post->id)
                        >
                            {{ $post->name }}{{ $post->client ? ' - ' . $post->client->name : '' }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('assigned_post_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="assignment_shift_name" :value="__('Turno asignado')" />
                <x-text-input id="assignment_shift_name" name="assignment_shift_name" type="text" class="mt-1 block w-full" value="{{ old('assignment_shift_name', $activeAssignment?->shift_name) }}" />
                <x-input-error :messages="$errors->get('assignment_shift_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="assignment_start_at" :value="__('Fecha de inicio')" />
                <x-text-input id="assignment_start_at" name="assignment_start_at" type="date" class="mt-1 block w-full" value="{{ old('assignment_start_at', optional($activeAssignment?->start_at)->format('Y-m-d')) }}" />
                <x-input-error :messages="$errors->get('assignment_start_at')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <x-input-label for="assignment_notes" :value="__('Notas de asignación')" />
                <textarea id="assignment_notes" name="assignment_notes" class="mt-1 block w-full rounded-md border-gray-300 text-sm" rows="3">{{ old('assignment_notes', $activeAssignment?->notes) }}</textarea>
                <x-input-error :messages="$errors->get('assignment_notes')" class="mt-2" />
            </div>
        </div>
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('workers.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
        {{ __('Cancelar') }}
    </a>
    <x-primary-button>
        {{ isset($worker) ? __('Guardar cambios') : __('Guardar') }}
    </x-primary-button>
</div>
