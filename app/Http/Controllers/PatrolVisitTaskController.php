<?php

namespace App\Http\Controllers;

use App\Models\PatrolVisit;
use App\Models\PatrolVisitTask;
use App\Models\Weapon;
use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatrolVisitTaskController extends Controller
{
    public function store(Request $request, PatrolVisit $visit)
    {
        $this->authorize('update', $visit->shift);

        $definitions = PatrolVisitTask::definitions();
        $taskTypes = array_keys($definitions);

        $data = $request->validate([
            'task_type' => ['required', Rule::in($taskTypes)],
            'worker_id' => ['nullable', 'exists:workers,id'],
            'weapon_id' => ['nullable', 'exists:weapons,id'],
            'status' => ['nullable', 'string', 'max:50'],
            'findings' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'checklist_answers' => ['nullable', 'array'],
            'checklist_answers.*' => ['nullable', 'string', 'max:50'],
        ]);

        $definition = $definitions[$data['task_type']];
        $scope = $definition['scope'];

        if ($scope === PatrolVisitTask::SCOPE_GUARD) {
            if (empty($data['worker_id'])) {
                return back()->withErrors(['worker_id' => 'Debe seleccionar un guarda.'])->withInput();
            }

            $worker = Worker::findOrFail($data['worker_id']);
            abort_unless((int) $worker->client_id === (int) $visit->client_id, 422);
            abort_unless(
                Worker::query()
                    ->whereKey($worker->id)
                    ->assignedToPost($visit->post_id)
                    ->exists(),
                422,
                'El trabajador no esta asignado al puesto visitado.'
            );
        }

        if ($scope === PatrolVisitTask::SCOPE_WEAPON) {
            if (empty($data['weapon_id'])) {
                return back()->withErrors(['weapon_id' => 'Debe seleccionar un arma.'])->withInput();
            }

            $weaponAllowed = Weapon::whereKey($data['weapon_id'])
                ->where(function ($query) use ($visit) {
                    $query->whereHas('activeClientAssignment', function ($assignmentQuery) use ($visit) {
                        $assignmentQuery->where('client_id', $visit->client_id);
                    })->orWhereHas('activePostAssignment', function ($assignmentQuery) use ($visit) {
                        $assignmentQuery->where('post_id', $visit->post_id);
                    });
                })
                ->exists();

            abort_unless($weaponAllowed, 422, 'El arma no esta disponible para este puesto.');
        }

        $answers = collect($data['checklist_answers'] ?? [])
            ->filter(fn ($value, $key) => in_array($key, array_keys($definition['questions']), true))
            ->all();

        PatrolVisitTask::create([
            'patrol_visit_id' => $visit->id,
            'post_id' => $visit->post_id,
            'worker_id' => $data['worker_id'] ?? null,
            'weapon_id' => $data['weapon_id'] ?? null,
            'task_type' => $data['task_type'],
            'subject_scope' => $scope,
            'frequency' => $definition['frequency'],
            'period_key' => $definition['frequency'] === PatrolVisitTask::FREQUENCY_MONTHLY ? now()->format('Y-m') : null,
            'status' => $data['status'] ?? null,
            'checklist_answers' => $answers ?: null,
            'findings' => $data['findings'] ?? null,
            'recommendations' => $data['recommendations'] ?? null,
            'completed_at' => now(),
        ]);

        return redirect()->route('patrol.visits.show', $visit)->with('status', 'Actividad registrada.');
    }
}
