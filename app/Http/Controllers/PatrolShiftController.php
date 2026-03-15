<?php

namespace App\Http\Controllers;

use App\Models\PatrolMotorcycle;
use App\Models\PatrolShift;
use App\Models\Post;
use App\Services\PatrolMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatrolShiftController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', PatrolShift::class);

        $user = $request->user();
        $query = PatrolShift::with(['user', 'motorcycle', 'visits.post']);

        if (!$user->isAdmin() && !$user->isAuditor()) {
            $query->where('user_id', $user->id);
        }

        $shifts = $query->latest('started_at')
            ->paginate(12)
            ->withQueryString();

        $activeShift = PatrolShift::with(['user', 'motorcycle', 'visits.post.client'])->withCount(['locations', 'visits'])
            ->where('user_id', $user->id)
            ->where('status', PatrolShift::STATUS_OPEN)
            ->latest('started_at')
            ->first();

        $motorcycle = $this->activeMotorcycleForUser($user->id);

        return view('patrol_shifts_index', [
            'shifts' => $shifts,
            'activeShift' => $activeShift,
            'motorcycle' => $motorcycle,
            'requiresMotorcycleProfile' => !$this->hasReadyMotorcycleProfile($motorcycle),
            'supervisorChecklist' => PatrolShift::supervisorChecklistDefinitions(),
            'motorcycleChecklist' => PatrolShift::motorcycleChecklistDefinitions(),
        ]);
    }

    public function storeMotorcycle(Request $request, PatrolMediaService $mediaService)
    {
        $this->authorize('create', PatrolShift::class);

        $user = $request->user();
        $motorcycle = $this->activeMotorcycleForUser($user->id);
        $data = $request->validate($this->motorcycleProfileRules());

        $this->validateMotorcycleDocumentPresence($request, $motorcycle);

        DB::transaction(function () use ($data, $request, $user, $motorcycle, $mediaService) {
            $motorcycleData = [
                'assigned_user_id' => $user->id,
                'plate' => $data['motorcycle_plate'],
                'brand' => $data['motorcycle_brand'],
                'line' => $data['motorcycle_line'] ?? null,
                'model' => $data['motorcycle_model'] ?? null,
                'color' => $data['motorcycle_color'] ?? null,
                'cylinder_capacity' => $data['motorcycle_cylinder_capacity'] ?? null,
                'internal_code' => $data['motorcycle_internal_code'] ?? null,
                'soat_expires_at' => $data['motorcycle_soat_expires_at'],
                'technical_review_expires_at' => $data['motorcycle_technical_review_expires_at'],
                'is_active' => true,
            ];

            if ($motorcycle) {
                $motorcycle->update($motorcycleData);
            } else {
                $motorcycle = PatrolMotorcycle::create($motorcycleData);
            }

            if ($request->hasFile('ownership_card_photo')) {
                $motorcycle->update([
                    'ownership_card_file_id' => $mediaService
                        ->storeUploadedFile($request->file('ownership_card_photo'), 'patrol/motorcycles/' . $motorcycle->id, $user->id)
                        ->id,
                ]);
            }

            if ($request->hasFile('soat_photo')) {
                $motorcycle->update([
                    'soat_file_id' => $mediaService
                        ->storeUploadedFile($request->file('soat_photo'), 'patrol/motorcycles/' . $motorcycle->id, $user->id)
                        ->id,
                ]);
            }

            if ($request->hasFile('technical_review_photo')) {
                $motorcycle->update([
                    'technical_review_file_id' => $mediaService
                        ->storeUploadedFile($request->file('technical_review_photo'), 'patrol/motorcycles/' . $motorcycle->id, $user->id)
                        ->id,
                ]);
            }
        });

        return redirect()
            ->route('patrol.shifts.index')
            ->with('status', 'Datos del vehiculo actualizados.');
    }

    public function create(Request $request)
    {
        $this->authorize('create', PatrolShift::class);

        $user = $request->user();
        $supervisorDocument = $this->resolveSupervisorDocument($user);
        if (!$supervisorDocument) {
            return redirect()
                ->route('patrol.shifts.index')
                ->withErrors([
                    'supervisor_profile' => 'El supervisor debe tener un trabajador vinculado con cedula para iniciar turno.',
                ]);
        }

        $activeShift = PatrolShift::where('user_id', $user->id)
            ->where('status', PatrolShift::STATUS_OPEN)
            ->latest('started_at')
            ->first();

        if ($activeShift) {
            return redirect()->route('patrol.shifts.show', $activeShift)
                ->with('status', 'Ya tienes un turno abierto.');
        }

        $motorcycle = $this->activeMotorcycleForUser($user->id);
        if (!$this->hasReadyMotorcycleProfile($motorcycle)) {
            return redirect()
                ->route('patrol.shifts.index')
                ->withErrors([
                    'motorcycle_profile' => 'Debe registrar o actualizar los datos del vehiculo antes de iniciar turno.',
                ]);
        }

        return view('patrol_shifts_create', compact('motorcycle'));
    }

    public function store(Request $request, PatrolMediaService $mediaService)
    {
        $this->authorize('create', PatrolShift::class);

        $user = $request->user();
        $supervisorDocument = $this->resolveSupervisorDocument($user);
        if (!$supervisorDocument) {
            return redirect()
                ->route('patrol.shifts.index')
                ->withErrors([
                    'supervisor_profile' => 'El supervisor debe tener un trabajador vinculado con cedula para iniciar turno.',
                ]);
        }

        $openShift = PatrolShift::where('user_id', $user->id)
            ->where('status', PatrolShift::STATUS_OPEN)
            ->exists();

        if ($openShift) {
            return redirect()->route('patrol.shifts.index')
                ->with('status', 'Ya existe un turno abierto para este supervisor.');
        }

        $motorcycle = $this->activeMotorcycleForUser($user->id);
        if (!$this->hasReadyMotorcycleProfile($motorcycle)) {
            return redirect()
                ->route('patrol.shifts.index')
                ->withErrors([
                    'motorcycle_profile' => 'Debe registrar o actualizar los datos del vehiculo antes de iniciar turno.',
                ]);
        }

        $supervisorChecklistRules = [];
        foreach (array_keys(PatrolShift::supervisorChecklistDefinitions()) as $key) {
            $supervisorChecklistRules["supervisor_checklist.$key"] = ['accepted'];
        }

        $motorcycleChecklistRules = [];
        foreach (array_keys(PatrolShift::motorcycleChecklistDefinitions()) as $key) {
            $motorcycleChecklistRules["motorcycle_daily_checklist.$key"] = ['accepted'];
        }

        $data = $request->validate(array_merge([
            'handover_notes' => ['nullable', 'string'],
            'start_odometer' => ['required', 'integer', 'min:0'],
            'last_maintenance_odometer' => ['nullable', 'integer', 'min:0'],
            'start_latitude' => ['nullable', 'numeric'],
            'start_longitude' => ['nullable', 'numeric'],
            'odometer_photo' => ['required', 'image', 'max:5120'],
        ], $supervisorChecklistRules, $motorcycleChecklistRules));

        $shift = null;

        DB::transaction(function () use ($data, $request, $user, $motorcycle, $mediaService, $supervisorDocument, &$shift) {
            $odometerPhoto = $mediaService->storeUploadedFile(
                $request->file('odometer_photo'),
                'patrol/shifts/odometer',
                $user->id
            );

            $shift = PatrolShift::create([
                'user_id' => $user->id,
                'patrol_motorcycle_id' => $motorcycle->id,
                'status' => PatrolShift::STATUS_OPEN,
                'started_at' => now(),
                'supervisor_document' => $supervisorDocument,
                'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), true),
                'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), true),
                'start_odometer' => $data['start_odometer'],
                'last_maintenance_odometer' => $data['last_maintenance_odometer'] ?? null,
                'start_odometer_photo_file_id' => $odometerPhoto->id,
                'start_latitude' => $data['start_latitude'] ?? null,
                'start_longitude' => $data['start_longitude'] ?? null,
                'handover_notes' => $data['handover_notes'] ?? null,
            ]);
        });

        return redirect()->route('patrol.shifts.show', $shift)->with('status', 'Turno iniciado.');
    }

    public function show(Request $request, PatrolShift $shift)
    {
        $this->authorize('view', $shift);

        $shift->load([
            'user',
            'motorcycle.ownershipCardFile',
            'motorcycle.soatFile',
            'motorcycle.technicalReviewFile',
            'startOdometerPhoto',
            'endOdometerPhoto',
            'visits.post.client',
            'locations' => fn ($query) => $query->latest('recorded_at')->limit(5),
        ]);

        $postsQuery = Post::with('client')->orderBy('name');
        $user = $request->user();
        if (!$user->hasFullClientAccess()) {
            $clientIds = $user->assignedClientIds();
            $postsQuery->whereIn('client_id', $clientIds);
        }
        $posts = $postsQuery->get();

        return view('patrol_shifts_show', [
            'shift' => $shift,
            'posts' => $posts,
            'supervisorChecklist' => PatrolShift::supervisorChecklistDefinitions(),
            'motorcycleChecklist' => PatrolShift::motorcycleChecklistDefinitions(),
        ]);
    }

    public function close(Request $request, PatrolShift $shift, PatrolMediaService $mediaService)
    {
        $this->authorize('update', $shift);

        if (!$shift->isOpen()) {
            return redirect()->route('patrol.shifts.show', $shift)->with('status', 'El turno ya estaba cerrado.');
        }

        $openVisits = $shift->visits()->whereNull('departed_at')->count();
        if ($openVisits > 0) {
            return redirect()
                ->route('patrol.shifts.show', $shift)
                ->withErrors([
                    'shift' => 'Debe cerrar todas las visitas del turno antes de cerrar el turno.',
                ]);
        }

        $data = $request->validate([
            'end_odometer' => ['nullable', 'integer', 'min:0'],
            'end_latitude' => ['nullable', 'numeric'],
            'end_longitude' => ['nullable', 'numeric'],
            'closing_notes' => ['nullable', 'string'],
            'end_odometer_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $endOdometerFileId = null;
        if ($request->hasFile('end_odometer_photo')) {
            $endOdometerFileId = $mediaService->storeUploadedFile(
                $request->file('end_odometer_photo'),
                'patrol/shifts/odometer',
                $request->user()?->id
            )->id;
        }

        $shift->update([
            'status' => PatrolShift::STATUS_CLOSED,
            'ends_at' => now(),
            'closed_at' => now(),
            'end_odometer' => $data['end_odometer'] ?? null,
            'end_odometer_photo_file_id' => $endOdometerFileId,
            'end_latitude' => $data['end_latitude'] ?? null,
            'end_longitude' => $data['end_longitude'] ?? null,
            'closing_notes' => $data['closing_notes'] ?? null,
        ]);

        return redirect()->route('patrol.shifts.show', $shift)->with('status', 'Turno cerrado.');
    }

    private function activeMotorcycleForUser(int $userId): ?PatrolMotorcycle
    {
        return PatrolMotorcycle::with(['ownershipCardFile', 'soatFile', 'technicalReviewFile'])
            ->where('assigned_user_id', $userId)
            ->where('is_active', true)
            ->latest('updated_at')
            ->first();
    }

    private function hasReadyMotorcycleProfile(?PatrolMotorcycle $motorcycle): bool
    {
        if (!$motorcycle) {
            return false;
        }

        if (
            blank($motorcycle->plate)
            || blank($motorcycle->brand)
            || blank($motorcycle->soat_expires_at)
            || blank($motorcycle->technical_review_expires_at)
        ) {
            return false;
        }

        if (!$motorcycle->ownershipCardFile || !$motorcycle->soatFile || !$motorcycle->technicalReviewFile) {
            return false;
        }

        return !$motorcycle->soat_expires_at->isPast()
            && !$motorcycle->technical_review_expires_at->isPast();
    }

    private function motorcycleProfileRules(): array
    {
        return [
            'motorcycle_plate' => ['required', 'string', 'max:20'],
            'motorcycle_brand' => ['required', 'string', 'max:100'],
            'motorcycle_line' => ['nullable', 'string', 'max:100'],
            'motorcycle_model' => ['nullable', 'string', 'max:100'],
            'motorcycle_color' => ['nullable', 'string', 'max:50'],
            'motorcycle_cylinder_capacity' => ['nullable', 'string', 'max:50'],
            'motorcycle_internal_code' => ['nullable', 'string', 'max:50'],
            'motorcycle_soat_expires_at' => ['required', 'date'],
            'motorcycle_technical_review_expires_at' => ['required', 'date'],
            'ownership_card_photo' => ['nullable', 'image', 'max:5120'],
            'soat_photo' => ['nullable', 'image', 'max:5120'],
            'technical_review_photo' => ['nullable', 'image', 'max:5120'],
        ];
    }

    private function validateMotorcycleDocumentPresence(Request $request, ?PatrolMotorcycle $motorcycle): void
    {
        if ((!$motorcycle || !$motorcycle->ownershipCardFile) && !$request->hasFile('ownership_card_photo')) {
            $request->validate([
                'ownership_card_photo' => ['required'],
            ], [
                'ownership_card_photo.required' => 'Debe cargar la tarjeta de propiedad.',
            ]);
        }

        if ((!$motorcycle || !$motorcycle->soatFile) && !$request->hasFile('soat_photo')) {
            $request->validate([
                'soat_photo' => ['required'],
            ], [
                'soat_photo.required' => 'Debe cargar la foto del SOAT.',
            ]);
        }

        if ((!$motorcycle || !$motorcycle->technicalReviewFile) && !$request->hasFile('technical_review_photo')) {
            $request->validate([
                'technical_review_photo' => ['required'],
            ], [
                'technical_review_photo.required' => 'Debe cargar la foto de tecnomecanica.',
            ]);
        }
    }

    private function resolveSupervisorDocument($user): ?string
    {
        $user->loadMissing('worker');

        return filled($user->worker?->document)
            ? (string) $user->worker->document
            : null;
    }
}

