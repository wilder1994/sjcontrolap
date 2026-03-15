<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Post;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerPostAssignment;
use Illuminate\Database\Seeder;

class DemoPatrolSeeder extends Seeder
{
    public function run(): void
    {
        $clientsData = [
            [
                'name' => 'Conjunto Residencial Altos del Lago',
                'nit' => '901100001',
                'legal_representative' => 'Carlos Andres Mejia',
                'contact_name' => 'Paula Andrea Rios',
                'email' => 'administracion@altosdellago.com',
                'address' => 'Calle 12 # 45-18',
                'neighborhood' => 'Ciudad Jardin',
                'city' => 'Cali',
                'department' => 'Valle del Cauca',
                'latitude' => 3.3751200,
                'longitude' => -76.5402100,
                'post_name' => 'Porteria Principal Altos del Lago',
                'post_address' => 'Calle 12 # 45-18 Porteria Principal',
                'post_notes' => 'Puesto residencial con control de acceso peatonal y vehicular.',
            ],
            [
                'name' => 'Parque Industrial Orion',
                'nit' => '901100002',
                'legal_representative' => 'Luis Fernando Cobo',
                'contact_name' => 'Sandra Milena Toro',
                'email' => 'seguridad@orionindustrial.com',
                'address' => 'Carrera 18 # 90-35',
                'neighborhood' => 'Acopi',
                'city' => 'Yumbo',
                'department' => 'Valle del Cauca',
                'latitude' => 3.5843600,
                'longitude' => -76.4901800,
                'post_name' => 'Acceso Logistico Orion',
                'post_address' => 'Carrera 18 # 90-35 Acceso Logistico',
                'post_notes' => 'Puesto industrial con control de ingreso de carga y visitantes.',
            ],
            [
                'name' => 'Centro Comercial Mirador Plaza',
                'nit' => '901100003',
                'legal_representative' => 'Jorge Eliecer Montoya',
                'contact_name' => 'Maria Fernanda Solarte',
                'email' => 'operaciones@miradorplaza.com',
                'address' => 'Avenida 6N # 32-45',
                'neighborhood' => 'Granada',
                'city' => 'Cali',
                'department' => 'Valle del Cauca',
                'latitude' => 3.4649200,
                'longitude' => -76.5314400,
                'post_name' => 'Ingreso Principal Mirador Plaza',
                'post_address' => 'Avenida 6N # 32-45 Ingreso Principal',
                'post_notes' => 'Puesto comercial con monitoreo de visitantes y proveedores.',
            ],
            [
                'name' => 'Clinica Santa Isabel',
                'nit' => '901100004',
                'legal_representative' => 'Martha Lucia Benitez',
                'contact_name' => 'Oscar Javier Valencia',
                'email' => 'coordinacion@clinicasantaisabel.com',
                'address' => 'Calle 5B # 34-22',
                'neighborhood' => 'San Fernando',
                'city' => 'Cali',
                'department' => 'Valle del Cauca',
                'latitude' => 3.4387800,
                'longitude' => -76.5458700,
                'post_name' => 'Urgencias Santa Isabel',
                'post_address' => 'Calle 5B # 34-22 Acceso Urgencias',
                'post_notes' => 'Puesto hospitalario con control de acceso de ambulancias y acompañantes.',
            ],
            [
                'name' => 'Bodega Logistica Pacifico',
                'nit' => '901100005',
                'legal_representative' => 'Ricardo Antonio Salas',
                'contact_name' => 'Juliana Marcela Perez',
                'email' => 'control@bodegapacifico.com',
                'address' => 'Via Cali - Palmira Km 7',
                'neighborhood' => 'Zona Franca',
                'city' => 'Palmira',
                'department' => 'Valle del Cauca',
                'latitude' => 3.5614300,
                'longitude' => -76.3028500,
                'post_name' => 'Puerta Vehicular Pacifico',
                'post_address' => 'Via Cali - Palmira Km 7 Puerta Vehicular',
                'post_notes' => 'Puesto logistico con inspeccion de vehiculos de carga.',
            ],
        ];

        $clients = collect();
        $posts = collect();

        foreach ($clientsData as $clientData) {
            $client = Client::updateOrCreate(
                ['nit' => $clientData['nit']],
                collect($clientData)->only([
                    'name',
                    'nit',
                    'legal_representative',
                    'contact_name',
                    'email',
                    'address',
                    'neighborhood',
                    'city',
                    'department',
                    'latitude',
                    'longitude',
                ])->all()
            );

            $post = Post::updateOrCreate(
                [
                    'client_id' => $client->id,
                    'name' => $clientData['post_name'],
                ],
                [
                    'address' => $clientData['post_address'],
                    'city' => $clientData['city'],
                    'department' => $clientData['department'],
                    'latitude' => $clientData['latitude'],
                    'longitude' => $clientData['longitude'],
                    'notes' => $clientData['post_notes'],
                ]
            );

            $clients->push($client);
            $posts->push($post);
        }

        $supervisorUserOne = User::where('email', 'supervisor1@example.com')->first();
        $supervisorUserTwo = User::where('email', 'supervisor2@example.com')->first();

        $supervisorWorkers = [
            [
                'user' => $supervisorUserOne,
                'client_id' => $clients[0]->id,
                'name' => 'Supervisor 1',
                'document' => '1002003001',
                'notes' => 'Supervisor de prueba asignado a patrullaje general zona sur.',
            ],
            [
                'user' => $supervisorUserTwo,
                'client_id' => $clients[1]->id,
                'name' => 'Supervisor 2',
                'document' => '1002003002',
                'notes' => 'Supervisor de prueba asignado a patrullaje general zona norte.',
            ],
        ];

        foreach ($supervisorWorkers as $supervisorWorkerData) {
            if (!$supervisorWorkerData['user']) {
                continue;
            }

            $worker = Worker::updateOrCreate(
                ['document' => $supervisorWorkerData['document']],
                [
                    'client_id' => $supervisorWorkerData['client_id'],
                    'name' => $supervisorWorkerData['name'],
                    'role' => Worker::ROLE_SUPERVISOR,
                    'responsible_user_id' => null,
                    'notes' => $supervisorWorkerData['notes'],
                ]
            );

            $supervisorWorkerData['user']->update([
                'worker_id' => $worker->id,
                'name' => $supervisorWorkerData['name'],
            ]);

            $supervisorWorkerData['user']->clients()->sync($clients->pluck('id')->all());
        }

        $guardsData = [
            [
                'name' => 'Guarda Prueba 1',
                'document' => '110010001',
                'client_index' => 0,
                'post_index' => 0,
                'responsible_user_id' => $supervisorUserOne?->id,
                'notes' => 'Guarda de turno diurno para conjunto residencial.',
            ],
            [
                'name' => 'Guarda Prueba 2',
                'document' => '110010002',
                'client_index' => 1,
                'post_index' => 1,
                'responsible_user_id' => $supervisorUserOne?->id,
                'notes' => 'Guarda de control logistica y acceso industrial.',
            ],
            [
                'name' => 'Guarda Prueba 3',
                'document' => '110010003',
                'client_index' => 2,
                'post_index' => 2,
                'responsible_user_id' => $supervisorUserOne?->id,
                'notes' => 'Guarda de puesto comercial con revista de visitantes.',
            ],
            [
                'name' => 'Guarda Prueba 4',
                'document' => '110010004',
                'client_index' => 3,
                'post_index' => 3,
                'responsible_user_id' => $supervisorUserTwo?->id,
                'notes' => 'Guarda de area de urgencias con control de acceso prioritario.',
            ],
            [
                'name' => 'Guarda Prueba 5',
                'document' => '110010005',
                'client_index' => 4,
                'post_index' => 4,
                'responsible_user_id' => $supervisorUserTwo?->id,
                'notes' => 'Guarda de bodega con control de vehiculos de carga.',
            ],
        ];

        foreach ($guardsData as $guardData) {
            $worker = Worker::updateOrCreate(
                ['document' => $guardData['document']],
                [
                    'client_id' => $clients[$guardData['client_index']]->id,
                    'name' => $guardData['name'],
                    'role' => Worker::ROLE_GUARDA,
                    'responsible_user_id' => $guardData['responsible_user_id'],
                    'notes' => $guardData['notes'],
                ]
            );

            $post = $posts[$guardData['post_index']];
            $activeAssignment = $worker->postAssignments()->where('is_active', true)->first();

            if ($activeAssignment && (int) $activeAssignment->post_id !== (int) $post->id) {
                $activeAssignment->update([
                    'is_active' => false,
                    'end_at' => now()->toDateString(),
                ]);
                $activeAssignment = null;
            }

            if ($activeAssignment) {
                $activeAssignment->update([
                    'shift_name' => '06:00 - 18:00',
                    'start_at' => now()->toDateString(),
                    'end_at' => null,
                    'is_active' => true,
                    'assigned_by' => $guardData['responsible_user_id'],
                    'notes' => 'Asignacion de prueba para patrullaje.',
                ]);

                continue;
            }

            WorkerPostAssignment::create([
                'worker_id' => $worker->id,
                'post_id' => $post->id,
                'assigned_by' => $guardData['responsible_user_id'],
                'shift_name' => '06:00 - 18:00',
                'start_at' => now()->toDateString(),
                'end_at' => null,
                'is_active' => true,
                'notes' => 'Asignacion de prueba para patrullaje.',
            ]);
        }
    }
}
