<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolGuardReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_visit_id',
        'worker_id',
        'guard_name',
        'guard_document',
        'guard_photo_file_id',
        'guard_signature_file_id',
        'supervisor_signature_file_id',
        'supervisor_document',
        'remarks',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(PatrolVisit::class, 'patrol_visit_id');
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function guardPhoto()
    {
        return $this->belongsTo(File::class, 'guard_photo_file_id');
    }

    public function guardSignature()
    {
        return $this->belongsTo(File::class, 'guard_signature_file_id');
    }

    public function supervisorSignature()
    {
        return $this->belongsTo(File::class, 'supervisor_signature_file_id');
    }
}
