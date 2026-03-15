@php
    $user = $user ?? null;
    $selectedModules = old('module_permissions', isset($user) ? $user->modulePermissions() : []);
    $accessProfile = old('access_profile', isset($user) && $user->isAdmin() ? 'admin' : 'custom');
    $selectedWorkerId = old('worker_id', isset($user) ? $user->worker_id : null);
    $selectedResponsibilityLevel = old('responsibility_level_id', isset($user) ? $user->responsibility_level_id : null);
@endphp

<div
    class="grid grid-cols-1 gap-4 md:grid-cols-2"
    x-data="{
        accessProfile: @js($accessProfile),
        selectedModules: @js($selectedModules),
        hasTransfers() {
            return this.accessProfile === 'custom' && this.selectedModules.includes('{{ \App\Models\User::MODULE_TRANSFERS }}');
        }
    }"
>
    <div>
        <x-input-label for="name" :value="__('Nombre')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" value="{{ old('name', $user->name ?? '') }}" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Correo electronico')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" value="{{ old('email', $user->email ?? '') }}" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="access_profile" :value="__('Tipo de acceso')" />
        <select
            id="access_profile"
            name="access_profile"
            class="mt-1 block w-full rounded-md border-gray-300"
            x-model="accessProfile"
            required
        >
            <option value="admin">{{ __('Administrador') }}</option>
            <option value="custom">{{ __('Personalizado por modulos') }}</option>
        </select>
        <x-input-error :messages="$errors->get('access_profile')" class="mt-2" />
    </div>

    <div x-show="accessProfile === 'admin'">
        <x-input-label for="position_id" :value="__('Cargo')" />
        <select id="position_id" name="position_id" class="mt-1 block w-full rounded-md border-gray-300">
            <option value="">{{ __('Seleccione') }}</option>
            @foreach ($positions as $position)
                <option value="{{ $position->id }}" @selected(old('position_id', $user->position_id ?? null) == $position->id)>{{ $position->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('position_id')" class="mt-2" />
    </div>

    <div>
        <div class="flex items-center justify-between gap-3">
            <x-input-label for="worker_id" :value="__('Trabajador vinculado')" />
            <span class="text-xs text-amber-700" x-show="accessProfile === 'custom'">{{ __('Obligatorio para usuarios operativos') }}</span>
        </div>
        <select id="worker_id" name="worker_id" class="mt-1 block w-full rounded-md border-gray-300">
            <option value="">{{ __('Seleccione un trabajador') }}</option>
            @foreach ($workers as $workerOption)
                <option value="{{ $workerOption->id }}" @selected((string) $selectedWorkerId === (string) $workerOption->id)>
                    {{ $workerOption->name }}{{ $workerOption->client ? ' - ' . $workerOption->client->name : '' }}{{ $workerOption->role ? ' - ' . $workerOption->role : '' }}
                </option>
            @endforeach
        </select>
        <p class="mt-2 text-xs text-gray-500">
            {{ __('Los usuarios personalizados deben quedar vinculados a un trabajador. Si no tienen trabajador asignado, no podran ingresar al sistema.') }}
        </p>
        <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="is_active" :value="__('Estado')" />
        <select id="is_active" name="is_active" class="mt-1 block w-full rounded-md border-gray-300">
            <option value="1" @selected(old('is_active', isset($user) ? (string) $user->is_active : '1') === '1')>{{ __('Activo') }}</option>
            <option value="0" @selected(old('is_active', isset($user) ? (string) $user->is_active : '1') === '0')>{{ __('Inactivo') }}</option>
        </select>
        <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password" :value="isset($user) ? __('Contrasena nueva (opcional)') : __('Contrasena')" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! isset($user)" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password_confirmation" :value="__('Confirmar contrasena')" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! isset($user)" />
    </div>

    <div class="md:col-span-2 rounded-lg border border-gray-200 p-4" x-show="accessProfile === 'custom'">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">{{ __('Modulos habilitados') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('Seleccione exactamente los modulos que este usuario podra ver en el sistema.') }}</p>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600" x-text="`${selectedModules.length} modulos`"></span>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach ($moduleOptions as $moduleKey => $moduleLabel)
                <label class="flex items-start gap-3 rounded-md border border-gray-200 px-3 py-3 text-sm text-gray-700">
                    <input
                        type="checkbox"
                        name="module_permissions[]"
                        value="{{ $moduleKey }}"
                        class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                        x-model="selectedModules"
                        @checked(in_array($moduleKey, $selectedModules, true))
                    >
                    <span>{{ $moduleLabel }}</span>
                </label>
            @endforeach
        </div>

        <x-input-error :messages="$errors->get('module_permissions')" class="mt-2" />
        <x-input-error :messages="$errors->get('module_permissions.*')" class="mt-2" />
    </div>

    <div class="md:col-span-2 rounded-lg border border-amber-200 bg-amber-50 p-4" x-show="hasTransfers()">
        <x-input-label for="responsibility_level_id" :value="__('Nivel de responsabilidad para transferencias')" />
        <select id="responsibility_level_id" name="responsibility_level_id" class="mt-1 block w-full rounded-md border-gray-300">
            <option value="">{{ __('Seleccione') }}</option>
            @foreach ($responsibilityLevels as $level)
                <option value="{{ $level->id }}" @selected((string) $selectedResponsibilityLevel === (string) $level->id)>
                    {{ $level->level }} - {{ $level->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-2 text-xs text-amber-700">{{ __('Solo se solicita cuando el usuario tenga habilitado el modulo de transferencias.') }}</p>
        <x-input-error :messages="$errors->get('responsibility_level_id')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('users.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
        {{ __('Cancelar') }}
    </a>
    <x-primary-button>
        {{ isset($user) ? __('Guardar cambios') : __('Guardar') }}
    </x-primary-button>
</div>
