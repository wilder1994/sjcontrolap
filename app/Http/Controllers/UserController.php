<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Position;
use App\Models\ResponsibilityLevel;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!$request->user()?->isAdmin()) {
                abort(403);
            }

            return $next($request);
        });
    }

    public function index()
    {
        $users = User::with(['position', 'responsibilityLevel', 'clients', 'worker.client'])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $moduleOptions = User::moduleOptions();

        return view('users.index', compact('users', 'moduleOptions'));
    }

    public function create()
    {
        $positions = Position::orderBy('name')->get();
        $responsibilityLevels = ResponsibilityLevel::whereIn('level', [1, 2])->orderBy('level')->get();
        $workers = $this->availableWorkers();
        $moduleOptions = User::moduleOptions();

        return view('users.create', compact('positions', 'responsibilityLevels', 'workers', 'moduleOptions'));
    }

    public function store(Request $request)
    {
        $moduleKeys = array_keys(User::moduleOptions());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'access_profile' => ['required', 'in:admin,custom'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'responsibility_level_id' => ['nullable', 'exists:responsibility_levels,id'],
            'worker_id' => ['nullable', 'exists:workers,id', 'unique:users,worker_id'],
            'is_active' => ['required', 'boolean'],
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', 'in:' . implode(',', $moduleKeys)],
        ]);

        if ($data['access_profile'] === 'custom' && empty($data['module_permissions'])) {
            return back()
                ->withErrors(['module_permissions' => 'Seleccione al menos un modulo para este usuario.'])
                ->withInput();
        }

        if ($data['access_profile'] === 'custom' && empty($data['worker_id'])) {
            return back()
                ->withErrors(['worker_id' => 'Debe vincular un trabajador para crear este usuario.'])
                ->withInput();
        }

        if (
            $data['access_profile'] === 'custom'
            && in_array(User::MODULE_TRANSFERS, $data['module_permissions'] ?? [], true)
            && empty($data['responsibility_level_id'])
        ) {
            return back()
                ->withErrors(['responsibility_level_id' => 'Seleccione el nivel de responsabilidad para usuarios con transferencias.'])
                ->withInput();
        }

        $data['role'] = $data['access_profile'] === 'admin' ? 'ADMIN' : 'RESPONSABLE';
        $data['module_permissions'] = $data['access_profile'] === 'admin'
            ? null
            : array_values(array_intersect($data['module_permissions'] ?? [], $moduleKeys));

        if ($data['access_profile'] === 'admin') {
            $data['responsibility_level_id'] = null;
            $data['worker_id'] = null;
        } elseif (!in_array(User::MODULE_TRANSFERS, $data['module_permissions'], true)) {
            $data['responsibility_level_id'] = null;
        }

        if ($data['access_profile'] === 'custom') {
            $data['position_id'] = null;
        }

        $data['password'] = Hash::make($data['password']);
        unset($data['access_profile']);

        $user = User::create($data);

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'user_created',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'before' => null,
            'after' => $user->only(['name', 'email', 'role', 'position_id', 'responsibility_level_id', 'worker_id', 'is_active', 'module_permissions']),
        ]);

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        $positions = Position::orderBy('name')->get();
        $responsibilityLevels = ResponsibilityLevel::whereIn('level', [1, 2])->orderBy('level')->get();
        $workers = $this->availableWorkers($user);
        $moduleOptions = User::moduleOptions();

        return view('users.edit', compact('user', 'positions', 'responsibilityLevels', 'workers', 'moduleOptions'));
    }

    public function update(Request $request, User $user)
    {
        $moduleKeys = array_keys(User::moduleOptions());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'access_profile' => ['required', 'in:admin,custom'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'responsibility_level_id' => ['nullable', 'exists:responsibility_levels,id'],
            'worker_id' => ['nullable', 'exists:workers,id', 'unique:users,worker_id,' . $user->id],
            'is_active' => ['required', 'boolean'],
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', 'in:' . implode(',', $moduleKeys)],
        ]);

        if ($data['access_profile'] === 'custom' && empty($data['module_permissions'])) {
            return back()
                ->withErrors(['module_permissions' => 'Seleccione al menos un modulo para este usuario.'])
                ->withInput();
        }

        if ($data['access_profile'] === 'custom' && empty($data['worker_id'])) {
            return back()
                ->withErrors(['worker_id' => 'Debe vincular un trabajador para este usuario.'])
                ->withInput();
        }

        if (
            $data['access_profile'] === 'custom'
            && in_array(User::MODULE_TRANSFERS, $data['module_permissions'] ?? [], true)
            && empty($data['responsibility_level_id'])
        ) {
            return back()
                ->withErrors(['responsibility_level_id' => 'Seleccione el nivel de responsabilidad para usuarios con transferencias.'])
                ->withInput();
        }

        $data['role'] = $data['access_profile'] === 'admin' ? 'ADMIN' : 'RESPONSABLE';
        $data['module_permissions'] = $data['access_profile'] === 'admin'
            ? null
            : array_values(array_intersect($data['module_permissions'] ?? [], $moduleKeys));

        if ($data['access_profile'] === 'admin') {
            $data['responsibility_level_id'] = null;
            $data['worker_id'] = null;
        } elseif (!in_array(User::MODULE_TRANSFERS, $data['module_permissions'], true)) {
            $data['responsibility_level_id'] = null;
        }

        if ($data['access_profile'] === 'custom') {
            $data['position_id'] = null;
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $before = $user->only(['name', 'email', 'role', 'position_id', 'responsibility_level_id', 'worker_id', 'is_active', 'module_permissions']);
        unset($data['access_profile']);
        $user->update($data);

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'user_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'before' => $before,
            'after' => $user->only(['name', 'email', 'role', 'position_id', 'responsibility_level_id', 'worker_id', 'is_active', 'module_permissions']),
        ]);

        return redirect()->route('users.index')->with('status', 'Usuario actualizado.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate([
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : !$user->is_active;

        $before = ['is_active' => $user->is_active];
        $user->update(['is_active' => $isActive]);

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'user_status_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'before' => $before,
            'after' => ['is_active' => $isActive],
        ]);

        return redirect()->route('users.index')->with('status', 'Estado actualizado.');
    }

    public function destroy(User $user)
    {
        AuditLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'user_deleted',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'before' => $user->only(['name', 'email', 'role', 'is_active']),
            'after' => null,
        ]);

        $user->delete();

        return redirect()->route('users.index')->with('status', 'Usuario eliminado.');
    }

    private function availableWorkers(?User $user = null)
    {
        return Worker::query()
            ->with(['client', 'user'])
            ->where(function ($query) use ($user) {
                $query->whereDoesntHave('user');

                if ($user?->worker_id) {
                    $query->orWhereKey($user->worker_id);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
