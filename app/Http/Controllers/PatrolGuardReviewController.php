<?php

namespace App\Http\Controllers;

use App\Models\PatrolGuardReview;
use App\Models\PatrolVisit;
use App\Models\Worker;
use App\Services\PatrolMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatrolGuardReviewController extends Controller
{
    public function store(Request $request, PatrolVisit $visit, PatrolMediaService $mediaService)
    {
        $this->authorize('update', $visit->shift);

        $data = $request->validate([
            'worker_id' => ['required', 'exists:workers,id'],
            'remarks' => ['nullable', 'string'],
            'guard_photo' => ['required', 'image', 'max:5120'],
            'guard_signature_data' => ['required', 'string'],
            'supervisor_signature_data' => ['required', 'string'],
        ]);

        $worker = Worker::query()
            ->whereKey($data['worker_id'])
            ->where('client_id', $visit->client_id)
            ->assignedToPost($visit->post_id)
            ->firstOrFail();

        $guardName = trim((string) $worker->name);
        $guardDocument = trim((string) $worker->document);
        $supervisorDocument = trim((string) $visit->shift->supervisor_document);

        if ($guardName === '' || $guardDocument === '') {
            return back()->withErrors([
                'worker_id' => 'El guarda seleccionado debe tener nombre y cedula registrados.',
            ])->withInput();
        }

        if ($supervisorDocument === '') {
            return back()->withErrors([
                'guard_reviews' => 'El turno no tiene la cedula del supervisor registrada.',
            ])->withInput();
        }

        DB::transaction(function () use ($request, $visit, $data, $mediaService, $worker, $guardName, $guardDocument, $supervisorDocument) {
            $guardPhoto = $mediaService->storeUploadedFile(
                $request->file('guard_photo'),
                'patrol/visits/' . $visit->id . '/guards',
                $request->user()?->id
            );

            $guardSignature = $mediaService->storeDataUriImage(
                $data['guard_signature_data'],
                'patrol/visits/' . $visit->id . '/signatures',
                $request->user()?->id,
                'firma-guarda.png'
            );

            $supervisorSignature = $mediaService->storeDataUriImage(
                $data['supervisor_signature_data'],
                'patrol/visits/' . $visit->id . '/signatures',
                $request->user()?->id,
                'firma-supervisor.png'
            );

            PatrolGuardReview::create([
                'patrol_visit_id' => $visit->id,
                'worker_id' => $worker->id,
                'guard_name' => $guardName,
                'guard_document' => $guardDocument,
                'guard_photo_file_id' => $guardPhoto->id,
                'guard_signature_file_id' => $guardSignature->id,
                'supervisor_signature_file_id' => $supervisorSignature->id,
                'supervisor_document' => $supervisorDocument,
                'remarks' => $data['remarks'] ?? null,
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('patrol.visits.show', $visit)->with('status', 'Revista del guarda registrada.');
    }
}
