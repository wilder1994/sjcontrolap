<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Post;
use App\Models\ResponsibilityLevel;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponClientAssignment;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModulesAndWorkerAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_patrol_user_cannot_access_clients_module(): void
    {
        $user = User::factory()->create([
            'role' => 'RESPONSABLE',
            'module_permissions' => [User::MODULE_PATROL],
        ]);

        $this->actingAs($user)
            ->get(route('patrol.shifts.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_guard_with_active_post_assignment(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $client = Client::create([
            'name' => 'Cliente operativo',
            'nit' => '900123123',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $post = Post::create([
            'client_id' => $client->id,
            'name' => 'Puesto central',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $response = $this->actingAs($admin)->post(route('workers.store'), [
            'client_id' => $client->id,
            'name' => 'Guarda Prueba',
            'document' => '12345678',
            'role' => Worker::ROLE_GUARDA,
            'responsible_user_id' => $admin->id,
            'notes' => 'Asignado a patrulla',
            'assigned_post_id' => $post->id,
            'assignment_shift_name' => '06:00 - 18:00',
            'assignment_start_at' => now()->toDateString(),
            'assignment_notes' => 'Asignación inicial',
        ]);

        $response->assertRedirect(route('workers.index'));
        $this->assertDatabaseHas('workers', [
            'name' => 'Guarda Prueba',
            'role' => Worker::ROLE_GUARDA,
            'client_id' => $client->id,
        ]);
        $this->assertDatabaseHas('worker_post_assignments', [
            'post_id' => $post->id,
            'shift_name' => '06:00 - 18:00',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_see_custom_operational_user_in_portfolio_module(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $customUser = User::factory()->create([
            'role' => 'RESPONSABLE',
            'name' => 'Supervisor Operativo',
            'module_permissions' => [User::MODULE_PATROL, User::MODULE_CLIENTS],
        ]);

        $response = $this->actingAs($admin)->get(route('portfolios.index'));

        $response->assertOk();
        $response->assertSee('Supervisor Operativo');
    }

    public function test_custom_user_cannot_login_without_linked_worker(): void
    {
        $user = User::factory()->create([
            'role' => 'RESPONSABLE',
            'module_permissions' => [User::MODULE_PATROL],
            'password' => bcrypt('password'),
            'worker_id' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_create_custom_user_without_linked_worker(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Supervisor sin empleado',
            'email' => 'sin-empleado@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'access_profile' => 'custom',
            'is_active' => 1,
            'module_permissions' => [User::MODULE_PATROL],
        ]);

        $response->assertSessionHasErrors('worker_id');
        $this->assertDatabaseMissing('users', [
            'email' => 'sin-empleado@example.com',
        ]);
    }

    public function test_level_one_user_with_modules_can_view_weapon_from_assigned_client(): void
    {
        $levelOne = ResponsibilityLevel::create([
            'level' => 1,
            'name' => 'Operativo',
        ]);

        $client = Client::create([
            'name' => 'Cliente armas',
            'nit' => '900111222',
            'city' => 'Cali',
            'department' => 'Valle',
        ]);

        $user = User::factory()->create([
            'role' => 'RESPONSABLE',
            'module_permissions' => [User::MODULE_WEAPONS, User::MODULE_CLIENTS],
            'responsibility_level_id' => $levelOne->id,
        ]);
        $user->clients()->sync([$client->id]);

        $weapon = Weapon::create([
            'internal_code' => 'SJ-4001',
            'serial_number' => 'SER-4001',
            'weapon_type' => 'Pistola',
            'caliber' => '9mm',
            'brand' => 'Glock',
            'capacity' => '15',
            'ownership_type' => 'company_owned',
            'permit_type' => 'porte',
        ]);

        WeaponClientAssignment::create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $user->id,
            'assigned_by' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('weapons.show', $weapon));

        $response->assertOk();
        $response->assertSee('SJ-4001');
    }
}
