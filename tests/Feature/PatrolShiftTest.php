<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Worker;
use App\Models\WorkerPostAssignment;
use App\Models\PatrolVisit;
use App\Models\Post;
use App\Models\PatrolShift;
use App\Models\Weapon;
use App\Models\WeaponPostAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PatrolShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsible_user_can_view_patrol_module(): void
    {
        $user = User::factory()->create([
            'role' => 'RESPONSABLE',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('patrol.shifts.index'));

        $response->assertOk();
        $response->assertSee('Patrullaje');
    }

    public function test_responsible_user_can_start_a_patrol_shift(): void
    {
        Storage::fake('public');

        $client = Client::create([
            'name' => 'Cliente supervisor',
            'nit' => '900555444',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $worker = Worker::create([
            'client_id' => $client->id,
            'name' => 'Supervisor Prueba',
            'document' => '123456789',
            'role' => Worker::ROLE_SUPERVISOR,
        ]);

        $user = User::factory()->create([
            'role' => 'RESPONSABLE',
            'worker_id' => $worker->id,
        ]);

        $motorcycleResponse = $this
            ->actingAs($user)
            ->post(route('patrol.motorcycle.store'), [
                'motorcycle_plate' => 'ABC123',
                'motorcycle_brand' => 'Yamaha',
                'motorcycle_line' => 'XTZ',
                'motorcycle_model' => '2024',
                'motorcycle_color' => 'Azul',
                'motorcycle_cylinder_capacity' => '250',
                'motorcycle_internal_code' => 'M-01',
                'motorcycle_soat_expires_at' => now()->addMonths(6)->format('Y-m-d'),
                'motorcycle_technical_review_expires_at' => now()->addMonths(10)->format('Y-m-d'),
                'ownership_card_photo' => UploadedFile::fake()->image('tarjeta.jpg'),
                'soat_photo' => UploadedFile::fake()->image('soat.jpg'),
                'technical_review_photo' => UploadedFile::fake()->image('tecnomecanica.jpg'),
            ]);

        $motorcycleResponse->assertRedirect(route('patrol.shifts.index'));
        $this->assertDatabaseCount('patrol_motorcycles', 1);

        $response = $this
            ->actingAs($user)
            ->post(route('patrol.shifts.store'), [
                'supervisor_document' => '123456789',
                'handover_notes' => 'Turno recibido sin novedades.',
                'start_odometer' => 15000,
                'last_maintenance_odometer' => 14500,
                'start_latitude' => '3.4512300',
                'start_longitude' => '-76.5312200',
                'odometer_photo' => UploadedFile::fake()->image('odometro.jpg'),
                'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), '1'),
                'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), '1'),
            ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('patrol_shifts', 1);
        $this->assertDatabaseHas('patrol_shifts', [
            'user_id' => $user->id,
            'status' => PatrolShift::STATUS_OPEN,
            'supervisor_document' => '123456789',
        ]);
    }

    public function test_admin_can_register_weapon_review_for_a_visit(): void
    {
        config()->set('logging.default', 'null');
        config()->set('filesystems.disks.public.root', base_path('tests-output/public'));
        File::ensureDirectoryExists(base_path('tests-output/public'));

        $user = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $client = Client::create([
            'name' => 'Cliente prueba',
            'nit' => '900123456',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $post = Post::create([
            'client_id' => $client->id,
            'name' => 'Puesto norte',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $weapon = Weapon::create([
            'internal_code' => 'SJ-1001',
            'serial_number' => 'SER-001',
            'weapon_type' => 'Pistola',
            'caliber' => '9mm',
            'brand' => 'Glock',
            'capacity' => '15',
            'ownership_type' => 'company_owned',
            'permit_type' => 'porte',
            'permit_number' => 'PERM-001',
            'permit_expires_at' => now()->addYear()->format('Y-m-d'),
        ]);

        WeaponPostAssignment::create([
            'weapon_id' => $weapon->id,
            'post_id' => $post->id,
            'assigned_by' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $shift = PatrolShift::create([
            'user_id' => $user->id,
            'status' => PatrolShift::STATUS_OPEN,
            'started_at' => now(),
            'supervisor_document' => '99887766',
            'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), true),
            'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), true),
            'start_odometer' => 20000,
        ]);

        $visit = PatrolVisit::create([
            'patrol_shift_id' => $shift->id,
            'client_id' => $client->id,
            'post_id' => $post->id,
            'arrived_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('patrol.weapon_reviews.store', $visit), [
                'weapon_id' => $weapon->id,
                'internal_code' => 'SJ-1001',
                'serial_number' => 'SER-001',
                'weapon_type' => 'Pistola',
                'caliber' => '9mm',
                'brand' => 'Glock',
                'capacity' => '15',
                'ownership_type' => 'company_owned',
                'ownership_entity' => '',
                'permit_type' => 'porte',
                'permit_number' => 'PERM-001',
                'permit_expires_at' => now()->addYear()->format('Y-m-d'),
                'notes' => 'Sin novedades en el arma.',
                'review_status' => 'conforme',
                'cleaning_status' => 'conforme',
                'findings' => 'Sin hallazgos.',
                'recommendations' => 'Mantener aseo.',
                'photos' => [
                    UploadedFile::fake()->image('lado-derecho.jpg'),
                    UploadedFile::fake()->image('lado-izquierdo.jpg'),
                    UploadedFile::fake()->image('canon.jpg'),
                    UploadedFile::fake()->image('serie.jpg'),
                    UploadedFile::fake()->image('impronta.jpg'),
                ],
                'permit_photo' => UploadedFile::fake()->image('permiso.jpg'),
                'cleaning_photo' => UploadedFile::fake()->image('aseo.jpg'),
            ]);

        $response->assertRedirect(route('patrol.visits.show', $visit));
        $this->assertDatabaseCount('patrol_weapon_reviews', 1);
        $this->assertDatabaseCount('patrol_weapon_review_photos', 7);
        $this->assertDatabaseHas('patrol_visit_tasks', [
            'patrol_visit_id' => $visit->id,
            'weapon_id' => $weapon->id,
            'task_type' => 'armament_review',
        ]);
    }

    public function test_visit_cannot_be_closed_without_required_guard_review(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $client = Client::create([
            'name' => 'Cliente guardas',
            'nit' => '900999111',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $post = Post::create([
            'client_id' => $client->id,
            'name' => 'Puesto central',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $worker = Worker::create([
            'client_id' => $client->id,
            'name' => 'Guarda Uno',
            'document' => '10101010',
            'role' => Worker::ROLE_GUARDA,
        ]);

        WorkerPostAssignment::create([
            'worker_id' => $worker->id,
            'post_id' => $post->id,
            'assigned_by' => $user->id,
            'shift_name' => 'Diurno',
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $shift = PatrolShift::create([
            'user_id' => $user->id,
            'status' => PatrolShift::STATUS_OPEN,
            'started_at' => now(),
            'supervisor_document' => '44556677',
            'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), true),
            'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), true),
            'start_odometer' => 12000,
        ]);

        $visit = PatrolVisit::create([
            'patrol_shift_id' => $shift->id,
            'client_id' => $client->id,
            'post_id' => $post->id,
            'arrived_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->patch(route('patrol.visits.close', $visit));

        $response->assertSessionHasErrors('guard_reviews');
        $this->assertDatabaseHas('patrol_visits', [
            'id' => $visit->id,
            'departed_at' => null,
        ]);
    }

    public function test_shift_cannot_be_closed_while_it_has_open_visits(): void
    {
        $user = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $client = Client::create([
            'name' => 'Cliente turno',
            'nit' => '901000222',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $post = Post::create([
            'client_id' => $client->id,
            'name' => 'Puesto sur',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $shift = PatrolShift::create([
            'user_id' => $user->id,
            'status' => PatrolShift::STATUS_OPEN,
            'started_at' => now(),
            'supervisor_document' => '77889900',
            'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), true),
            'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), true),
            'start_odometer' => 18000,
        ]);

        PatrolVisit::create([
            'patrol_shift_id' => $shift->id,
            'client_id' => $client->id,
            'post_id' => $post->id,
            'arrived_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->patch(route('patrol.shifts.close', $shift), [
                'end_odometer' => 18120,
                'closing_notes' => 'Cierre de prueba.',
            ]);

        $response->assertSessionHasErrors('shift');
        $this->assertDatabaseHas('patrol_shifts', [
            'id' => $shift->id,
            'status' => PatrolShift::STATUS_OPEN,
            'closed_at' => null,
        ]);
    }
    public function test_guard_review_uses_selected_worker_data_and_shift_supervisor_document(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $client = Client::create([
            'name' => 'Cliente revista guarda',
            'nit' => '901111222',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $post = Post::create([
            'client_id' => $client->id,
            'name' => 'Puesto revista',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $worker = Worker::create([
            'client_id' => $client->id,
            'name' => 'Guarda Seleccionado',
            'document' => '80808080',
            'role' => Worker::ROLE_GUARDA,
        ]);

        WorkerPostAssignment::create([
            'worker_id' => $worker->id,
            'post_id' => $post->id,
            'assigned_by' => $user->id,
            'shift_name' => 'Nocturno',
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $shift = PatrolShift::create([
            'user_id' => $user->id,
            'status' => PatrolShift::STATUS_OPEN,
            'started_at' => now(),
            'supervisor_document' => '700700700',
            'supervisor_checklist' => array_fill_keys(array_keys(PatrolShift::supervisorChecklistDefinitions()), true),
            'motorcycle_daily_checklist' => array_fill_keys(array_keys(PatrolShift::motorcycleChecklistDefinitions()), true),
            'start_odometer' => 21000,
        ]);

        $visit = PatrolVisit::create([
            'patrol_shift_id' => $shift->id,
            'client_id' => $client->id,
            'post_id' => $post->id,
            'arrived_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('patrol.guard_reviews.store', $visit), [
                'worker_id' => $worker->id,
                'remarks' => 'Revista correcta.',
                'guard_photo' => UploadedFile::fake()->image('guarda.jpg'),
                'guard_signature_data' => 'data:image/png;base64,' . base64_encode('guard-signature'),
                'supervisor_signature_data' => 'data:image/png;base64,' . base64_encode('supervisor-signature'),
            ]);

        $response->assertRedirect(route('patrol.visits.show', $visit));
        $this->assertDatabaseHas('patrol_guard_reviews', [
            'patrol_visit_id' => $visit->id,
            'worker_id' => $worker->id,
            'guard_name' => 'Guarda Seleccionado',
            'guard_document' => '80808080',
            'supervisor_document' => '700700700',
        ]);
    }
}

