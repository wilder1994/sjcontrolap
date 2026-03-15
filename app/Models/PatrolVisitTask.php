<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolVisitTask extends Model
{
    use HasFactory;

    public const SCOPE_POST = 'post';
    public const SCOPE_GUARD = 'guard';
    public const SCOPE_WEAPON = 'weapon';

    public const FREQUENCY_MONTHLY = 'monthly';
    public const FREQUENCY_EVENTUAL = 'eventual';

    public const TASK_FACILITY_REVIEW = 'facility_review';
    public const TASK_BINDER_REVIEW = 'binder_review';
    public const TASK_EQUIPMENT_REVIEW = 'equipment_review';
    public const TASK_SECURITY_RECOMMENDATIONS = 'security_recommendations';
    public const TASK_ID_CARD_REVIEW = 'id_card_review';
    public const TASK_ARMAMENT_REVIEW = 'armament_review';
    public const TASK_NOVELTY = 'novelty';

    protected $fillable = [
        'patrol_visit_id',
        'post_id',
        'worker_id',
        'weapon_id',
        'task_type',
        'subject_scope',
        'frequency',
        'period_key',
        'status',
        'checklist_answers',
        'metadata',
        'findings',
        'recommendations',
        'completed_at',
    ];

    protected $casts = [
        'checklist_answers' => 'array',
        'metadata' => 'array',
        'completed_at' => 'datetime',
    ];

    public static function definitions(): array
    {
        return [
            self::TASK_FACILITY_REVIEW => [
                'label' => 'Verificacion de instalaciones',
                'scope' => self::SCOPE_POST,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [
                    'perimeter_lighting' => 'Iluminacion perimetral adecuada y funcional',
                    'exterior_cameras' => 'Camaras externas en funcionamiento',
                    'access_control' => 'Sistema de control de acceso en funcionamiento',
                    'critical_infrastructure' => 'Infraestructura critica asegurada',
                    'alarm_system' => 'Sistema de alarma funcional',
                    'evacuation_routes' => 'Senales y rutas de evacuacion visibles',
                ],
            ],
            self::TASK_BINDER_REVIEW => [
                'label' => 'Verificacion de carpeta de consignas',
                'scope' => self::SCOPE_POST,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [
                    'daily_log_complete' => 'Bitacora diaria completa',
                    'incident_reports_updated' => 'Reportes de novedad al dia',
                    'visitor_records_updated' => 'Registro de visitas actualizado',
                    'written_procedures_available' => 'Procedimientos escritos disponibles',
                ],
            ],
            self::TASK_EQUIPMENT_REVIEW => [
                'label' => 'Elementos de dotacion',
                'scope' => self::SCOPE_GUARD,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [
                    'uniform_complete' => 'Uniforme completo, limpio y en buen estado',
                    'radio_operational' => 'Radio o medio de comunicacion operativo',
                    'protocol_equipment' => 'Dotacion interna segun protocolo',
                    'personal_presentation' => 'Presentacion personal adecuada',
                ],
            ],
            self::TASK_SECURITY_RECOMMENDATIONS => [
                'label' => 'Recomendaciones de seguridad',
                'scope' => self::SCOPE_POST,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [],
            ],
            self::TASK_ID_CARD_REVIEW => [
                'label' => 'Revista de carnet',
                'scope' => self::SCOPE_GUARD,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [
                    'id_card_visible' => 'Carnet visible',
                    'id_card_valid' => 'Carnet vigente',
                    'employee_identification_match' => 'La identificacion coincide con el guarda',
                ],
            ],
            self::TASK_ARMAMENT_REVIEW => [
                'label' => 'Revista y aseo de armamento',
                'scope' => self::SCOPE_WEAPON,
                'frequency' => self::FREQUENCY_MONTHLY,
                'questions' => [],
            ],
            self::TASK_NOVELTY => [
                'label' => 'Novedad o vulnerabilidad',
                'scope' => self::SCOPE_POST,
                'frequency' => self::FREQUENCY_EVENTUAL,
                'questions' => [],
            ],
        ];
    }

    public static function resultOptions(): array
    {
        return [
            'conforme' => 'Conforme',
            'no_conforme' => 'No conforme',
            'si' => 'Si',
            'no' => 'No',
            'n_a' => 'N/A',
            'bueno' => 'Bueno',
            'regular' => 'Regular',
            'critico' => 'Critico',
            'seguro' => 'Seguro',
        ];
    }

    public function visit()
    {
        return $this->belongsTo(PatrolVisit::class, 'patrol_visit_id');
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function weapon()
    {
        return $this->belongsTo(Weapon::class);
    }
}
