<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WorkerController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            $action = $request->route()?->getActionMethod();

            if ($action === 'index') {
                if (!$user?->canAccessModule(\App\Models\User::MODULE_WORKERS)) {
                    abort(403);
                }

                return $next($request);
            }

            if (!$user?->isAdmin()) {
                abort(403);
            }

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $query = Worker::with(['client', 'responsible', 'activePostAssignment.post', 'user']);
        $user = $request->user();
        $search = trim((string) $request->input('q', ''));
        $clientId = $request->integer('client_id');
        $role = $request->input('role');
        $responsibleId = $request->integer('responsible_user_id');

        if ($user && !$user->hasFullClientAccess()) {
            $clientIds = $user->assignedClientIds();
            $query->whereIn('client_id', $clientIds);
        }

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($clientId) {
            $query->where('client_id', $clientId);
        }

        if ($role) {
            $query->where('role', $role);
        }

        if ($responsibleId) {
            $query->where('responsible_user_id', $responsibleId);
        }

        $workers = $query->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        if ($user && !$user->hasFullClientAccess()) {
            $clients = Client::whereIn('id', $user->assignedClientIds())->orderBy('name')->get();
            $responsibles = collect([$user]);
        } else {
            $clients = Client::orderBy('name')->get();
            $responsibles = User::eligibleOperational()->orderBy('name')->get();
        }
        $roles = $this->roleOptions();

        return view('workers.index', compact('workers', 'clients', 'responsibles', 'roles', 'search', 'clientId', 'role', 'responsibleId'));
    }

    public function create()
    {
        $clients = Client::orderBy('name')->get();
        $responsibles = User::eligibleOperational()->orderBy('name')->get();
        $posts = Post::with('client')->orderBy('name')->get();
        $roles = $this->roleOptions();

        return view('workers.create', compact('clients', 'responsibles', 'posts', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'document' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'in:' . implode(',', array_keys($this->roleOptions()))],
            'responsible_user_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'assigned_post_id' => ['nullable', 'exists:posts,id'],
            'assignment_shift_name' => ['nullable', 'string', 'max:100'],
            'assignment_start_at' => ['nullable', 'date'],
            'assignment_notes' => ['nullable', 'string'],
        ]);

        $this->validateOperationalAssignment($data);

        $worker = DB::transaction(function () use ($data, $request) {
            $worker = Worker::create($this->extractWorkerData($data));
            $this->syncOperationalAssignment($worker, $data, $request->user()?->id);

            return $worker;
        });

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'worker_created',
            'auditable_type' => Worker::class,
            'auditable_id' => $worker->id,
            'before' => null,
            'after' => array_merge(
                $worker->only(['client_id', 'name', 'document', 'role', 'responsible_user_id']),
                ['assigned_post_id' => $worker->activePostAssignment?->post_id]
            ),
        ]);

        return redirect()->route('workers.index')->with('status', 'Trabajador creado.');
    }

    public function edit(Worker $worker)
    {
        $clients = Client::orderBy('name')->get();
        $responsibles = User::eligibleOperational()->orderBy('name')->get();
        $posts = Post::with('client')->orderBy('name')->get();
        $roles = $this->roleOptions();
        $worker->load('activePostAssignment.post');

        return view('workers.edit', compact('worker', 'clients', 'responsibles', 'posts', 'roles'));
    }

    public function update(Request $request, Worker $worker)
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'document' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'in:' . implode(',', array_keys($this->roleOptions()))],
            'responsible_user_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'assigned_post_id' => ['nullable', 'exists:posts,id'],
            'assignment_shift_name' => ['nullable', 'string', 'max:100'],
            'assignment_start_at' => ['nullable', 'date'],
            'assignment_notes' => ['nullable', 'string'],
        ]);

        $this->validateOperationalAssignment($data);

        $before = array_merge(
            $worker->only(['client_id', 'name', 'document', 'role', 'responsible_user_id', 'notes']),
            ['assigned_post_id' => $worker->activePostAssignment?->post_id]
        );

        DB::transaction(function () use ($worker, $data, $request) {
            $worker->update($this->extractWorkerData($data));
            $this->syncOperationalAssignment($worker, $data, $request->user()?->id);
        });
        $worker->load('activePostAssignment');

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'worker_updated',
            'auditable_type' => Worker::class,
            'auditable_id' => $worker->id,
            'before' => $before,
            'after' => array_merge(
                $worker->only(['client_id', 'name', 'document', 'role', 'responsible_user_id', 'notes']),
                ['assigned_post_id' => $worker->activePostAssignment?->post_id]
            ),
        ]);

        return redirect()->route('workers.index')->with('status', 'Trabajador actualizado.');
    }

    public function destroy(Worker $worker)
    {
        AuditLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'worker_deleted',
            'auditable_type' => Worker::class,
            'auditable_id' => $worker->id,
            'before' => $worker->only(['client_id', 'name', 'document', 'role', 'responsible_user_id']),
            'after' => null,
        ]);

        $worker->delete();

        return redirect()->route('workers.index')->with('status', 'Trabajador eliminado.');
    }

    private function roleOptions(): array
    {
        return [
            Worker::ROLE_ESCOLTA => 'Escolta',
            Worker::ROLE_SUPERVISOR => 'Supervisor',
            Worker::ROLE_GUARDA => 'Guarda',
            Worker::ROLE_OMT => 'OMT',
        ];
    }

    private function extractWorkerData(array $data): array
    {
        return collect($data)->only([
            'client_id',
            'name',
            'document',
            'role',
            'responsible_user_id',
            'notes',
        ])->all();
    }

    private function validateOperationalAssignment(array $data): void
    {
        $operationalRoles = [Worker::ROLE_GUARDA, Worker::ROLE_OMT];
        $assignedPostId = $data['assigned_post_id'] ?? null;

        if ($assignedPostId && !in_array($data['role'], $operationalRoles, true)) {
            throw ValidationException::withMessages([
                'assigned_post_id' => 'Solo los trabajadores con rol Guarda u OMT pueden asignarse a un puesto.',
            ]);
        }

        if (!$assignedPostId) {
            return;
        }

        $post = Post::query()->find($assignedPostId);

        if (!$post || (int) $post->client_id !== (int) $data['client_id']) {
            throw ValidationException::withMessages([
                'assigned_post_id' => 'El puesto seleccionado no pertenece al mismo cliente del trabajador.',
            ]);
        }
    }

    private function syncOperationalAssignment(Worker $worker, array $data, ?int $assignedBy): void
    {
        $assignedPostId = $data['assigned_post_id'] ?? null;
        $activeAssignments = $worker->postAssignments()->where('is_active', true);
        $today = now()->toDateString();

        if (!$assignedPostId || !in_array($worker->role, [Worker::ROLE_GUARDA, Worker::ROLE_OMT], true)) {
            $activeAssignments->get()->each(function ($assignment) use ($today) {
                $assignment->update([
                    'is_active' => false,
                    'end_at' => $assignment->end_at ?? $today,
                ]);
            });

            return;
        }

        $currentAssignment = $activeAssignments->first();

        if ($currentAssignment && (int) $currentAssignment->post_id !== (int) $assignedPostId) {
            $currentAssignment->update([
                'is_active' => false,
                'end_at' => $currentAssignment->end_at ?? $today,
            ]);
            $currentAssignment = null;
        }

        $assignmentData = [
            'post_id' => $assignedPostId,
            'shift_name' => $data['assignment_shift_name'] ?? null,
            'start_at' => $data['assignment_start_at'] ?? $today,
            'end_at' => null,
            'is_active' => true,
            'notes' => $data['assignment_notes'] ?? null,
            'assigned_by' => $assignedBy,
        ];

        if ($currentAssignment) {
            $currentAssignment->update($assignmentData);

            return;
        }

        $worker->postAssignments()->create($assignmentData);
    }
}
