<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolWeaponReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_visit_id',
        'weapon_id',
        'worker_id',
        'patrol_guard_review_id',
        'weapon_snapshot',
        'review_status',
        'cleaning_status',
        'findings',
        'recommendations',
        'reviewed_at',
    ];

    protected $casts = [
        'weapon_snapshot' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public static function photoDescriptions(): array
    {
        return array_merge(WeaponPhoto::DESCRIPTIONS, [
            'permit_photo' => 'Foto del permiso',
            'cleaning_evidence' => 'Evidencia del aseo',
        ]);
    }

    public function visit()
    {
        return $this->belongsTo(PatrolVisit::class, 'patrol_visit_id');
    }

    public function weapon()
    {
        return $this->belongsTo(Weapon::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function guardReview()
    {
        return $this->belongsTo(PatrolGuardReview::class, 'patrol_guard_review_id');
    }

    public function photos()
    {
        return $this->hasMany(PatrolWeaponReviewPhoto::class);
    }
}
