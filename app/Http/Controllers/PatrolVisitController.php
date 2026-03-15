<?php

namespace App\Http\Controllers;

use App\Models\PatrolShift;
use App\Models\PatrolVisit;
use App\Models\PatrolVisitTask;
use App\Models\Post;
use App\Models\Weapon;
use App\Models\Worker;
use Illuminate\Http\Request;

class PatrolVisitController extends Controller
{
    public function store(Request $request, PatrolShift $shift)
    {
        $this->authorize('update', $shift);

        if (!$shift->isOpen()) {
            return redirect()->route('patrol.shifts.show', $shift)->with('status', 'No puede registrar visitas en un turno cerrado.');
        }

        $data = $request->validate([
            'post_id' => ['required', 'exists:posts,id'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'general_notes' => ['nullable', 'string'],
            'vulnerabilities' => ['nullable', 'string'],
        ]);

        $post = Post::with('client')->findOrFail($data['post_id']);
        $user = $request->user();

        abort_unless($user->canAccessClient($post->client_id), 403);

        $visit = PatrolVisit::create([
            'patrol_shift_id' => $shift->id,
            'client_id' => $post->client_id,
            'post_id' => $post->id,
            'arrived_at' => now(),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'address_snapshot' => $post->address,
            'general_notes' => $data['general_notes'] ?? null,
            'vulnerabilities' => $data['vulnerabilities'] ?? null,
        ]);

        return redirect()->route('patrol.visits.show', $visit)->with('status', 'Visita registrada.');
    }

    public function show(Request $request, PatrolVisit $visit)
    {
        $this->authorize('view', $visit->shift);

        $visit->load([
            'shift.user',
            'post.client',
            'guardReviews.guardPhoto',
            'guardReviews.guardSignature',
            'guardReviews.supervisorSignature',
            'guardReviews.worker',
            'tasks.worker',
            'tasks.weapon',
            'weaponReviews.weapon',
            'weaponReviews.worker',
            'weaponReviews.guardReview',
            'weaponReviews.photos.file',
        ]);

        $user = $request->user();
        abort_unless($user->canAccessClient($visit->client_id), 403);

        $workersQuery = Worker::query()
            ->with('activePostAssignment.post')
            ->where('client_id', $visit->client_id)
            ->operational()
            ->assignedToPost($visit->post_id)
            ->orderBy('name');

        $weapons = Weapon::query()
            ->where(function ($query) use ($visit) {
                $query->whereHas('activeClientAssignment', function ($assignmentQuery) use ($visit) {
                    $assignmentQuery->where('client_id', $visit->client_id);
                })->orWhereHas('activePostAssignment', function ($assignmentQuery) use ($visit) {
                    $assignmentQuery->where('post_id', $visit->post_id);
                });
            })
            ->orderBy('internal_code')
            ->get();

        $currentPeriod = now()->format('Y-m');
        $taskDefinitions = PatrolVisitTask::definitions();
        $genericTaskDefinitions = collect($taskDefinitions)
            ->reject(fn ($definition, $type) => $type === PatrolVisitTask::TASK_ARMAMENT_REVIEW)
            ->all();
        $periodTasks = PatrolVisitTask::where('post_id', $visit->post_id)
            ->where('period_key', $currentPeriod)
            ->get()
            ->groupBy('task_type');

        return view('patrol_visits_show', [
            'visit' => $visit,
            'workers' => $workersQuery->get(),
            'weapons' => $weapons,
            'taskDefinitions' => $taskDefinitions,
            'genericTaskDefinitions' => $genericTaskDefinitions,
            'resultOptions' => PatrolVisitTask::resultOptions(),
            'periodTasks' => $periodTasks,
            'currentPeriod' => $currentPeriod,
        ]);
    }

    public function close(Request $request, PatrolVisit $visit)
    {
        $this->authorize('update', $visit->shift);

        if ($visit->isClosed()) {
            return redirect()->route('patrol.visits.show', $visit)->with('status', 'La visita ya estaba cerrada.');
        }

        if (!$visit->hasRequiredGuardReviews()) {
            return redirect()
                ->route('patrol.visits.show', $visit)
                ->withErrors([
                    'guard_reviews' => 'Debe registrar la revista obligatoria de los guardas antes de cerrar la visita.',
                ]);
        }

        $data = $request->validate([
            'general_notes' => ['nullable', 'string'],
            'vulnerabilities' => ['nullable', 'string'],
        ]);

        $visit->update([
            'departed_at' => now(),
            'general_notes' => $data['general_notes'] ?? $visit->general_notes,
            'vulnerabilities' => $data['vulnerabilities'] ?? $visit->vulnerabilities,
        ]);

        return redirect()->route('patrol.shifts.show', $visit->shift)->with('status', 'Visita cerrada.');
    }
}
