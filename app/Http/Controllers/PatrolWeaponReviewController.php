<?php

namespace App\Http\Controllers;

use App\Models\PatrolGuardReview;
use App\Models\PatrolVisit;
use App\Models\PatrolVisitTask;
use App\Models\PatrolWeaponReview;
use App\Models\PatrolWeaponReviewPhoto;
use App\Models\Weapon;
use App\Models\WeaponPhoto;
use App\Models\Worker;
use App\Services\PatrolMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatrolWeaponReviewController extends Controller
{
    public function create(Request $request, PatrolVisit $visit)
    {
        $this->authorize('update', $visit->shift);

        $visit->load(['post.client', 'guardReviews.worker']);

        $weapons = $this->availableWeapons($visit);
        $workers = Worker::query()
            ->where('client_id', $visit->client_id)
            ->operational()
            ->assignedToPost($visit->post_id)
            ->orderBy('name')
            ->get();
        $guardReviews = $visit->guardReviews()->with('worker')->latest('reviewed_at')->get();

        $selectedWeapon = null;
        $weaponId = $request->integer('weapon_id');
        if ($weaponId) {
            $selectedWeapon = $weapons->firstWhere('id', $weaponId);
        }

        return view('patrol_weapon_reviews_create', [
            'visit' => $visit,
            'weapons' => $weapons,
            'workers' => $workers,
            'guardReviews' => $guardReviews,
            'selectedWeapon' => $selectedWeapon,
            'selectedWorkerId' => $request->integer('worker_id') ?: null,
            'selectedGuardReviewId' => $request->integer('guard_review_id') ?: null,
            'ownershipTypes' => [
                'company_owned' => 'Propiedad de la empresa',
                'leased' => 'Arrendada',
                'third_party' => 'Terceros',
            ],
            'resultOptions' => PatrolVisitTask::resultOptions(),
        ]);
    }

    public function store(Request $request, PatrolVisit $visit, PatrolMediaService $mediaService)
    {
        $this->authorize('update', $visit->shift);

        $weapon = Weapon::with(['activeClientAssignment', 'activePostAssignment'])->findOrFail($request->integer('weapon_id'));
        abort_unless($this->weaponIsAvailableForVisit($weapon, $visit), 422, 'El arma no esta disponible para este puesto.');

        $guardReviewId = $request->integer('guard_review_id');
        $workerId = $request->integer('worker_id');

        $guardReview = null;
        if ($guardReviewId) {
            $guardReview = PatrolGuardReview::where('patrol_visit_id', $visit->id)->findOrFail($guardReviewId);
        }

        $worker = null;
        if ($workerId) {
            $worker = Worker::query()
                ->whereKey($workerId)
                ->where('client_id', $visit->client_id)
                ->assignedToPost($visit->post_id)
                ->firstOrFail();
        } elseif ($guardReview?->worker_id) {
            $worker = $guardReview->worker;
        }

        $data = $request->validate([
            'weapon_id' => ['required', 'exists:weapons,id'],
            'worker_id' => ['nullable', 'exists:workers,id'],
            'guard_review_id' => ['nullable', 'exists:patrol_guard_reviews,id'],
            'internal_code' => ['required', 'string', 'max:100'],
            'serial_number' => ['required', 'string', 'max:100'],
            'weapon_type' => ['required', Rule::in(['Escopeta', 'Pistola', 'Revólver', 'Uzi', 'RevÃ³lver'])],
            'caliber' => ['required', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'string', 'max:50'],
            'ownership_type' => ['required', Rule::in(['company_owned', 'leased', 'third_party'])],
            'ownership_entity' => ['nullable', 'string', 'max:255'],
            'permit_type' => ['required', Rule::in(['porte', 'tenencia'])],
            'permit_number' => ['required', 'string', 'max:100'],
            'permit_expires_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'review_status' => ['required', 'string', 'max:50'],
            'cleaning_status' => ['required', 'string', 'max:50'],
            'findings' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'photos' => ['required', 'array', 'size:5'],
            'photos.*' => ['required', 'image', 'max:5120'],
            'permit_photo' => ['required', 'image', 'max:5120'],
            'cleaning_photo' => ['required', 'image', 'max:5120'],
        ]);

        $snapshot = [
            'internal_code' => $data['internal_code'],
            'serial_number' => $data['serial_number'],
            'weapon_type' => $data['weapon_type'],
            'caliber' => $data['caliber'],
            'brand' => $data['brand'],
            'capacity' => $data['capacity'],
            'ownership_type' => $data['ownership_type'],
            'ownership_entity' => $data['ownership_entity'] ?? null,
            'permit_type' => $data['permit_type'],
            'permit_number' => $data['permit_number'],
            'permit_expires_at' => $data['permit_expires_at'],
            'notes' => $data['notes'] ?? null,
        ];

        $photoFiles = array_combine(array_keys(WeaponPhoto::DESCRIPTIONS), $request->file('photos'));

        DB::transaction(function () use ($visit, $weapon, $worker, $guardReview, $snapshot, $data, $mediaService, $request, $photoFiles) {
            $review = PatrolWeaponReview::create([
                'patrol_visit_id' => $visit->id,
                'weapon_id' => $weapon->id,
                'worker_id' => $worker?->id,
                'patrol_guard_review_id' => $guardReview?->id,
                'weapon_snapshot' => $snapshot,
                'review_status' => $data['review_status'],
                'cleaning_status' => $data['cleaning_status'],
                'findings' => $data['findings'] ?? null,
                'recommendations' => $data['recommendations'] ?? null,
                'reviewed_at' => now(),
            ]);

            foreach ($photoFiles as $description => $file) {
                $storedFile = $mediaService->storeUploadedFile(
                    $file,
                    'patrol/weapon-reviews/' . $review->id,
                    $request->user()?->id
                );

                PatrolWeaponReviewPhoto::create([
                    'patrol_weapon_review_id' => $review->id,
                    'file_id' => $storedFile->id,
                    'description' => $description,
                ]);
            }

            foreach ([
                'permit_photo' => $request->file('permit_photo'),
                'cleaning_evidence' => $request->file('cleaning_photo'),
            ] as $description => $file) {
                $storedFile = $mediaService->storeUploadedFile(
                    $file,
                    'patrol/weapon-reviews/' . $review->id,
                    $request->user()?->id
                );

                PatrolWeaponReviewPhoto::create([
                    'patrol_weapon_review_id' => $review->id,
                    'file_id' => $storedFile->id,
                    'description' => $description,
                ]);
            }

            PatrolVisitTask::create([
                'patrol_visit_id' => $visit->id,
                'post_id' => $visit->post_id,
                'worker_id' => $worker?->id,
                'weapon_id' => $weapon->id,
                'task_type' => PatrolVisitTask::TASK_ARMAMENT_REVIEW,
                'subject_scope' => PatrolVisitTask::SCOPE_WEAPON,
                'frequency' => PatrolVisitTask::FREQUENCY_MONTHLY,
                'period_key' => now()->format('Y-m'),
                'status' => $data['review_status'],
                'metadata' => ['patrol_weapon_review_id' => $review->id],
                'findings' => $data['findings'] ?? null,
                'recommendations' => $data['recommendations'] ?? null,
                'completed_at' => now(),
            ]);
        });

        return redirect()->route('patrol.visits.show', $visit)->with('status', 'Revista de armamento registrada.');
    }

    private function availableWeapons(PatrolVisit $visit)
    {
        return Weapon::query()
            ->with(['activeClientAssignment.client', 'activePostAssignment.post'])
            ->where(function ($query) use ($visit) {
                $query->whereHas('activeClientAssignment', function ($assignmentQuery) use ($visit) {
                    $assignmentQuery->where('client_id', $visit->client_id);
                })->orWhereHas('activePostAssignment', function ($assignmentQuery) use ($visit) {
                    $assignmentQuery->where('post_id', $visit->post_id);
                });
            })
            ->orderBy('internal_code')
            ->get();
    }

    private function weaponIsAvailableForVisit(Weapon $weapon, PatrolVisit $visit): bool
    {
        $clientMatch = (int) optional($weapon->activeClientAssignment)->client_id === (int) $visit->client_id;
        $postMatch = (int) optional($weapon->activePostAssignment)->post_id === (int) $visit->post_id;

        return $clientMatch || $postMatch;
    }
}
