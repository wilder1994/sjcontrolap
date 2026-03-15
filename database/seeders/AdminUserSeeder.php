<?php

namespace Database\Seeders;

use App\Models\Position;
use App\Models\ResponsibilityLevel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $positions = Position::pluck('id', 'name');
        $levels = ResponsibilityLevel::pluck('id', 'level');

        $users = [
            [
                'name' => 'Wilder Rivera',
                'email' => 'wilder.rivera@example.com',
                'password' => 'WilderA9K3',
                'role' => 'ADMIN',
                'position' => 'Gerencia General',
                'responsibility_level' => null,
                'is_active' => true,
                'module_permissions' => null,
            ],
            [
                'name' => 'Andres San Miguel',
                'email' => 'andres.sanmiguel@example.com',
                'password' => 'AndresM7P2',
                'role' => 'ADMIN',
                'position' => 'Gerencia General',
                'responsibility_level' => null,
                'is_active' => true,
                'module_permissions' => null,
            ],
            [
                'name' => 'Supervisor 1',
                'email' => 'supervisor1@example.com',
                'password' => '12345678',
                'role' => 'RESPONSABLE',
                'position' => 'Supervisor',
                'responsibility_level' => 1,
                'is_active' => true,
                'module_permissions' => [User::MODULE_PATROL],
            ],
            [
                'name' => 'Supervisor 2',
                'email' => 'supervisor2@example.com',
                'password' => '12345678',
                'role' => 'RESPONSABLE',
                'position' => 'Supervisor',
                'responsibility_level' => 1,
                'is_active' => true,
                'module_permissions' => [User::MODULE_PATROL],
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make($user['password']),
                    'role' => $user['role'],
                    'position_id' => $positions[$user['position']] ?? null,
                    'responsibility_level_id' => $levels[$user['responsibility_level']] ?? null,
                    'is_active' => $user['is_active'],
                    'module_permissions' => $user['module_permissions'],
                ]
            );
        }
    }
}
