<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use App\Models\WeaponClientAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResponsiblePortfolioController extends Controller
{
    public function index()
    {
        $this->authorizeAdmin();

        $responsibles = $this->portfolioUsersQuery()
            ->with('worker')
            ->orderBy('name')
            ->get();

        return view('portfolios.index', compact('responsibles'));
    }

    public function edit(User $user)
    {
        $this->authorizeAdmin();

        if (!$this->canManagePortfolioUser($user)) {
            abort(404);
        }

        $clients = Client::orderBy('name')->get();
        $assigned = $user->clients()->pluck('clients.id')->all();
        $blockedClientCounts = WeaponClientAssignment::query()
            ->where('responsible_user_id', $user->id)
            ->where('is_active', true)
            ->selectRaw('client_id, count(*) as total')
            ->groupBy('client_id')
            ->pluck('total', 'client_id')
            ->all();
        $responsibles = $this->portfolioUsersQuery()
            ->with('worker')
            ->orderBy('name')
            ->get();

        return view('portfolios.edit', compact('user', 'clients', 'assigned', 'blockedClientCounts', 'responsibles'));
    }

    public function update(Request $request, User $user)
    {
        $authUser = $request->user();
        $this->authorizeAdmin($authUser);

        if (!$this->canManagePortfolioUser($user)) {
            abort(404);
        }

        $data = $request->validate([
            'clients' => ['array'],
            'clients.*' => ['exists:clients,id'],
        ]);

        $before = $user->clients()->pluck('clients.id')->all();
        $after = $data['clients'] ?? [];
        $removed = array_values(array_diff($before, $after));

        if (!empty($removed)) {
            $blocked = WeaponClientAssignment::query()
                ->where('responsible_user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('client_id', $removed)
                ->selectRaw('client_id, count(*) as total')
                ->groupBy('client_id')
                ->pluck('total', 'client_id')
                ->all();

            if (!empty($blocked)) {
                $blockedNames = Client::whereIn('id', array_keys($blocked))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all();

                $details = collect($blocked)
                    ->map(function ($count, $clientId) use ($blockedNames) {
                        $name = $blockedNames[$clientId] ?? ('Cliente ' . $clientId);
                        return $name . ' (' . $count . ')';
                    })
                    ->implode(', ');

                return back()
                    ->withInput()
                    ->withErrors([
                        'clients' => 'No se pueden quitar las asignaciones porque tiene armas asignadas: ' . $details . '. Debe reasignarlas o transferirlas primero.',
                    ]);
            }
        }

        $user->clients()->sync($after);

        AuditLog::create([
            'user_id' => $authUser->id,
            'action' => 'portfolio_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'before' => ['client_ids' => $before],
            'after' => ['client_ids' => $after],
        ]);

        return redirect()->route('portfolios.index')->with('status', 'Asignaciones actualizadas.');
    }

    public function transfer(Request $request, User $user)
    {
        $authUser = $request->user();
        $this->authorizeAdmin($authUser);

        if (!$this->canManagePortfolioUser($user)) {
            abort(404);
        }

        $data = $request->validate([
            'to_user_id' => ['required', 'exists:users,id'],
            'clients' => ['required', 'array', 'min:1'],
            'clients.*' => ['exists:clients,id'],
        ]);

        $toUser = $this->portfolioUsersQuery()->find($data['to_user_id']);
        if (!$toUser) {
            return back()->withErrors(['to_user_id' => 'El usuario destino no es válido.']);
        }

        if ($toUser->id === $user->id) {
            return back()->withErrors(['to_user_id' => 'El usuario destino debe ser diferente.']);
        }

        $clientIds = array_values(array_unique($data['clients']));
        $ownedClientIds = $user->clients()->whereIn('clients.id', $clientIds)->pluck('clients.id')->all();
        if (count($ownedClientIds) !== count($clientIds)) {
            return back()->withErrors(['clients' => 'Seleccione solo clientes que pertenezcan a las asignaciones actuales.']);
        }

        DB::transaction(function () use ($authUser, $user, $toUser, $clientIds) {
            foreach ($clientIds as $clientId) {
                $toUser->clients()->syncWithoutDetaching([$clientId]);
                $user->clients()->detach($clientId);
            }

            $assignments = WeaponClientAssignment::query()
                ->where('responsible_user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('client_id', $clientIds)
                ->get();

            foreach ($assignments as $assignment) {
                $before = [
                    'responsible_user_id' => $assignment->responsible_user_id,
                    'client_id' => $assignment->client_id,
                ];

                $assignment->update([
                    'responsible_user_id' => $toUser->id,
                ]);

                AuditLog::create([
                    'user_id' => $authUser->id,
                    'action' => 'client_responsible_transferred',
                    'auditable_type' => WeaponClientAssignment::class,
                    'auditable_id' => $assignment->id,
                    'before' => $before,
                    'after' => [
                        'responsible_user_id' => $toUser->id,
                        'client_id' => $assignment->client_id,
                    ],
                ]);
            }

            AuditLog::create([
                'user_id' => $authUser->id,
                'action' => 'portfolio_transferred',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'before' => [
                    'from_user_id' => $user->id,
                    'to_user_id' => $toUser->id,
                    'client_ids' => $clientIds,
                ],
                'after' => [
                    'from_user_id' => $user->id,
                    'to_user_id' => $toUser->id,
                    'client_ids' => $clientIds,
                ],
            ]);
        });

        return redirect()->route('portfolios.index')->with('status', 'Asignaciones transferidas.');
    }

    private function canManagePortfolioUser(User $user): bool
    {
        return $user->isAdmin()
            || $user->canAccessModule(User::MODULE_CLIENTS)
            || $user->canAccessModule(User::MODULE_WEAPONS)
            || $user->canAccessModule(User::MODULE_PATROL)
            || $user->canAccessModule(User::MODULE_TRANSFERS);
    }

    private function authorizeAdmin(?User $user = null): void
    {
        $user = $user ?? request()->user();

        if (!$user || !$user->isAdmin()) {
            abort(403);
        }
    }

    private function portfolioUsersQuery()
    {
        return User::query()
            ->eligibleOperational()
            ->withAnyModuleAccess([
                User::MODULE_CLIENTS,
                User::MODULE_WEAPONS,
                User::MODULE_PATROL,
                User::MODULE_TRANSFERS,
            ]);
    }
}
