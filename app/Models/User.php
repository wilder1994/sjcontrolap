<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const MODULE_PATROL = 'patrol';
    public const MODULE_WEAPONS = 'weapons';
    public const MODULE_CLIENTS = 'clients';
    public const MODULE_POSTS = 'posts';
    public const MODULE_WORKERS = 'workers';
    public const MODULE_MAP = 'map';
    public const MODULE_TRANSFERS = 'transfers';
    public const MODULE_REPORTS = 'reports';
    public const MODULE_ALERTS = 'alerts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'position_id',
        'responsibility_level_id',
        'worker_id',
        'is_active',
        'module_permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'module_permissions' => 'array',
    ];

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function responsibilityLevel()
    {
        return $this->belongsTo(ResponsibilityLevel::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function clients()
    {
        return $this->belongsToMany(Client::class, 'user_clients')->withTimestamps();
    }

    public function patrolShifts()
    {
        return $this->hasMany(PatrolShift::class);
    }

    public function patrolMotorcycles()
    {
        return $this->hasMany(PatrolMotorcycle::class, 'assigned_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isResponsible(): bool
    {
        return $this->role === 'RESPONSABLE';
    }

    public function isAuditor(): bool
    {
        return $this->role === 'AUDITOR';
    }

    public static function moduleOptions(): array
    {
        return [
            self::MODULE_PATROL => 'Patrullaje',
            self::MODULE_WEAPONS => 'Armamento',
            self::MODULE_CLIENTS => 'Clientes',
            self::MODULE_POSTS => 'Puestos',
            self::MODULE_WORKERS => 'Trabajadores',
            self::MODULE_MAP => 'Mapa',
            self::MODULE_TRANSFERS => 'Transferencias',
            self::MODULE_REPORTS => 'Reportes',
            self::MODULE_ALERTS => 'Alertas',
        ];
    }

    public static function defaultModulesForRole(?string $role): array
    {
        return match ($role) {
            'ADMIN' => array_keys(self::moduleOptions()),
            'AUDITOR' => [
                self::MODULE_WEAPONS,
                self::MODULE_CLIENTS,
                self::MODULE_POSTS,
                self::MODULE_WORKERS,
                self::MODULE_MAP,
                self::MODULE_TRANSFERS,
                self::MODULE_REPORTS,
                self::MODULE_ALERTS,
                self::MODULE_PATROL,
            ],
            default => [
                self::MODULE_WEAPONS,
                self::MODULE_CLIENTS,
                self::MODULE_POSTS,
                self::MODULE_WORKERS,
                self::MODULE_MAP,
                self::MODULE_TRANSFERS,
                self::MODULE_PATROL,
            ],
        };
    }

    public function modulePermissions(): array
    {
        $permissions = $this->module_permissions;

        if (is_array($permissions) && !empty($permissions)) {
            return array_values(array_intersect($permissions, array_keys(self::moduleOptions())));
        }

        return self::defaultModulesForRole($this->role);
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($module, $this->modulePermissions(), true);
    }

    public function hasFullClientAccess(): bool
    {
        return $this->isAdmin() || ($this->role === 'AUDITOR' && empty($this->module_permissions));
    }

    public function assignedClientIds(): array
    {
        if ($this->hasFullClientAccess()) {
            return [];
        }

        $clientIds = $this->clients()->pluck('clients.id')->map(fn ($id) => (int) $id)->all();
        if ($this->worker?->client_id) {
            $clientIds[] = (int) $this->worker->client_id;
        }

        return array_values(array_unique(array_filter($clientIds)));
    }

    public function canAccessClient(?int $clientId): bool
    {
        if ($this->hasFullClientAccess()) {
            return true;
        }

        if (!$clientId) {
            return false;
        }

        return in_array((int) $clientId, $this->assignedClientIds(), true);
    }

    public function responsibilityLevelNumber(): ?int
    {
        if ($this->responsibilityLevel) {
            return (int) $this->responsibilityLevel->level;
        }

        if (!$this->responsibility_level_id) {
            return null;
        }

        return (int) optional($this->responsibilityLevel()->first())->level;
    }

    public function isResponsibleLevelOne(): bool
    {
        return $this->isResponsible() && $this->responsibilityLevelNumber() === 1;
    }

    public function isResponsibleReadOnly(): bool
    {
        return $this->isResponsible() && $this->responsibilityLevelNumber() === 2;
    }

    public function isReadOnlyOperator(): bool
    {
        return $this->isAuditor() || $this->isResponsibleReadOnly();
    }

    public function hasWorkerAssignment(): bool
    {
        return !is_null($this->worker_id);
    }

    public function requiresWorkerAssignment(): bool
    {
        return !$this->isAdmin();
    }

    public function scopeEligibleOperational(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $builder) {
                $builder->where('role', 'ADMIN')
                    ->orWhereNull('module_permissions')
                    ->orWhereJsonContains('module_permissions', self::MODULE_CLIENTS)
                    ->orWhereJsonContains('module_permissions', self::MODULE_WORKERS)
                    ->orWhereJsonContains('module_permissions', self::MODULE_WEAPONS)
                    ->orWhereJsonContains('module_permissions', self::MODULE_PATROL)
                    ->orWhereJsonContains('module_permissions', self::MODULE_TRANSFERS);
            });
    }

    public function scopeWithModuleAccess(Builder $query, string $module): Builder
    {
        return $query->where(function (Builder $builder) use ($module) {
            $builder->where('role', 'ADMIN')
                ->orWhereNull('module_permissions')
                ->orWhereJsonContains('module_permissions', $module);
        });
    }

    public function scopeWithAnyModuleAccess(Builder $query, array $modules): Builder
    {
        return $query->where(function (Builder $builder) use ($modules) {
            $builder->where('role', 'ADMIN')
                ->orWhereNull('module_permissions');

            foreach ($modules as $module) {
                $builder->orWhereJsonContains('module_permissions', $module);
            }
        });
    }
}
