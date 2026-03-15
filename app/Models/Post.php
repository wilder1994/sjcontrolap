<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'name',
        'address',
        'city',
        'department',
        'latitude',
        'longitude',
        'notes',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function assignments()
    {
        return $this->hasMany(WeaponPostAssignment::class);
    }

    public function patrolVisits()
    {
        return $this->hasMany(PatrolVisit::class);
    }

    public function patrolTasks()
    {
        return $this->hasMany(PatrolVisitTask::class);
    }

    public function workerAssignments()
    {
        return $this->hasMany(WorkerPostAssignment::class);
    }

    public function activeWorkerAssignments()
    {
        return $this->hasMany(WorkerPostAssignment::class)->where('is_active', true);
    }
}
