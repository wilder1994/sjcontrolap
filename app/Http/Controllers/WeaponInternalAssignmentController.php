<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Weapon;
use App\Models\AuditLog;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponWorkerAssignment;
use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeaponInternalAssignmentController extends Controller
{
    public function store(Request $request, Weapon $weapon)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        $data = $request->validate([
            'post_id' => ['nullable', 'exists:posts,id'],
            'worker_id' => ['nullable', 'exists:workers,id'],
            'start_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string'],
            'ammo_count' => ['nullable', 'integer', 'min:0'],
            'provider_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $postId = $data['post_id'] ?? null;
        $workerId = $data['worker_id'] ?? null;
        $replace = $request->boolean('replace');

        if (($postId && $workerId) || (!$postId && !$workerId)) {
            abort(422, 'Seleccione un puesto o un trabajador.');
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if (!$activeClientAssignment) {
            abort(422, 'El arma no tiene destino operativo activo.');
        }

        $this->authorizeInternalAssignment($weapon, $user, $activeClientAssignment->responsible_user_id);

        $activePost = $weapon->activePostAssignment()->first();
        $activeWorker = $weapon->activeWorkerAssignment()->first();
        $isSamePost = $postId && $activePost && $activePost->post_id === (int) $postId;
        $isSameWorker = $workerId && $activeWorker && $activeWorker->worker_id === (int) $workerId;

        if (($activePost || $activeWorker) && !$replace && !($isSamePost || $isSameWorker)) {
            return back()
                ->withInput()
                ->with('replace_warning', true)
                ->with('replace_message', 'Ya existe una asignación interna activa. Confirma si deseas reemplazarla.');
        }

        $startAt = $data['start_at'] ?? now()->toDateString();
        $reason = $data['reason'] ?? null;
        $ammoCount = $data['ammo_count'] ?? null;
        $providerCount = $data['provider_count'] ?? null;

        DB::transaction(function () use ($weapon, $user, $postId, $workerId, $startAt, $reason, $ammoCount, $providerCount, $activeClientAssignment) {
            $before = $this->currentInternalState($weapon);
            $this->closeActiveAssignments($weapon);

            if ($postId) {
                $post = Post::findOrFail($postId);
                $this->ensureClientMatches($user, $post->client_id, $activeClientAssignment->client_id, $post->name);

                $assignment = WeaponPostAssignment::create([
                    'weapon_id' => $weapon->id,
                    'post_id' => $post->id,
                    'assigned_by' => $user->id,
                    'start_at' => $startAt,
                    'is_active' => true,
                    'reason' => $reason,
                    'ammo_count' => $ammoCount,
                    'provider_count' => $providerCount,
                ]);

                $this->logInternalAssignment($user, $weapon, 'internal_assigned_post', $before, [
                    'post_id' => $post->id,
                    'assignment_id' => $assignment->id,
                    'start_at' => $startAt,
                ]);

                return;
            }

            $worker = Worker::findOrFail($workerId);
            $this->ensureClientMatches($user, $worker->client_id, $activeClientAssignment->client_id, $worker->name);

            $assignment = WeaponWorkerAssignment::create([
                'weapon_id' => $weapon->id,
                'worker_id' => $worker->id,
                'assigned_by' => $user->id,
                'start_at' => $startAt,
                'is_active' => true,
                'reason' => $reason,
                'ammo_count' => $ammoCount,
                'provider_count' => $providerCount,
            ]);

            $this->logInternalAssignment($user, $weapon, 'internal_assigned_worker', $before, [
                'worker_id' => $worker->id,
                'assignment_id' => $assignment->id,
                'start_at' => $startAt,
            ]);
        });

        return redirect()->route('weapons.show', $weapon)->with('status', 'Asignacion interna actualizada.');
    }

    public function retire(Request $request, Weapon $weapon)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        $activeClientAssignment = $weapon->activeClientAssignment()->first();
        if ($activeClientAssignment) {
            $this->authorizeInternalAssignment($weapon, $user, $activeClientAssignment->responsible_user_id);
        } elseif (!$user->isAdmin()) {
            abort(403);
        }

        $before = $this->currentInternalState($weapon);
        $closed = $this->closeActiveAssignments($weapon);

        if (!$closed) {
            return redirect()->route('weapons.show', $weapon)->with('status', 'El arma no tiene asignacion interna activa.');
        }

        $this->logInternalAssignment($user, $weapon, 'internal_assignment_retired', $before, [
            'post_id' => null,
            'worker_id' => null,
        ]);

        return redirect()->route('weapons.show', $weapon)->with('status', 'Asignacion interna retirada.');
    }

    private function authorizeInternalAssignment(Weapon $weapon, $user, ?int $responsibleUserId): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if (!$user->isResponsibleLevelOne()) {
            abort(403);
        }

        if (!$responsibleUserId || $responsibleUserId !== $user->id) {
            abort(403);
        }
    }

    private function ensureClientMatches($user, int $targetClientId, int $weaponClientId, string $label): void
    {
        if ($targetClientId !== $weaponClientId) {
            abort(403, 'El destino interno debe pertenecer al cliente actual.');
        }

        if ($user->isAdmin()) {
            return;
        }

        if (!$user->canAccessClient($targetClientId)) {
            abort(403, 'El cliente no pertenece a sus asignaciones.');
        }
    }

    private function closeActiveAssignments(Weapon $weapon): bool
    {
        $now = now()->toDateString();
        $closed = false;

        $activePost = $weapon->activePostAssignment()->first();
        if ($activePost) {
            $activePost->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
            $closed = true;
        }

        $activeWorker = $weapon->activeWorkerAssignment()->first();
        if ($activeWorker) {
            $activeWorker->update([
                'end_at' => $now,
                'is_active' => null,
            ]);
            $closed = true;
        }

        return $closed;
    }

    private function currentInternalState(Weapon $weapon): array
    {
        $activePost = $weapon->activePostAssignment()->first();
        $activeWorker = $weapon->activeWorkerAssignment()->first();

        return [
            'post_id' => $activePost?->post_id,
            'post_assignment_id' => $activePost?->id,
            'worker_id' => $activeWorker?->worker_id,
            'worker_assignment_id' => $activeWorker?->id,
        ];
    }

    private function logInternalAssignment($user, Weapon $weapon, string $action, array $before, array $after): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'auditable_type' => Weapon::class,
            'auditable_id' => $weapon->id,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
