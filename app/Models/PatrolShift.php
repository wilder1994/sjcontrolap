<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolShift extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'user_id',
        'patrol_motorcycle_id',
        'status',
        'started_at',
        'ends_at',
        'closed_at',
        'supervisor_document',
        'supervisor_checklist',
        'motorcycle_daily_checklist',
        'start_odometer',
        'end_odometer',
        'last_maintenance_odometer',
        'start_odometer_photo_file_id',
        'end_odometer_photo_file_id',
        'start_latitude',
        'start_longitude',
        'end_latitude',
        'end_longitude',
        'handover_notes',
        'closing_notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'closed_at' => 'datetime',
        'supervisor_checklist' => 'array',
        'motorcycle_daily_checklist' => 'array',
    ];

    public static function supervisorChecklistDefinitions(): array
    {
        return [
            'received_handover' => 'Recibio el relevo del turno anterior',
            'radio_operational' => 'Radio o medio de comunicacion operativo',
            'corporate_phone_operational' => 'Celular corporativo operativo',
            'route_plan_received' => 'Plan de trabajo y ruta asignada',
            'support_equipment_complete' => 'Elementos de apoyo completos',
            'handover_novelties_recorded' => 'Novedades de relevo registradas',
        ];
    }

    public static function motorcycleChecklistDefinitions(): array
    {
        return [
            'oil_level_ok' => 'Nivel de aceite',
            'lights_ok' => 'Luces',
            'helmet_ok' => 'Casco',
            'ppe_ok' => 'Protecciones EPP',
            'fuel_level_ok' => 'Nivel de gasolina',
            'raincoat_ok' => 'Impermeable',
            'boots_ok' => 'Botas',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function motorcycle()
    {
        return $this->belongsTo(PatrolMotorcycle::class, 'patrol_motorcycle_id');
    }

    public function startOdometerPhoto()
    {
        return $this->belongsTo(File::class, 'start_odometer_photo_file_id');
    }

    public function endOdometerPhoto()
    {
        return $this->belongsTo(File::class, 'end_odometer_photo_file_id');
    }

    public function locations()
    {
        return $this->hasMany(PatrolShiftLocation::class);
    }

    public function visits()
    {
        return $this->hasMany(PatrolVisit::class)->latest('arrived_at');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
