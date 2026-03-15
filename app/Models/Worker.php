<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Worker extends Model
{
    use HasFactory;

    public const ROLE_ESCOLTA = 'ESCOLTA';
    public const ROLE_SUPERVISOR = 'SUPERVISOR';
    public const ROLE_GUARDA = 'GUARDA';
    public const ROLE_OMT = 'OMT';

    protected $fillable = [
        'client_id',
        'name',
        'document',
        'role',
        'responsible_user_id',
        'notes',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function assignments()
    {
        return $this->hasMany(WeaponWorkerAssignment::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function postAssignments()
    {
        return $this->hasMany(WorkerPostAssignment::class);
    }

    public function activePostAssignment()
    {
        return $this->hasOne(WorkerPostAssignment::class)->where('is_active', true);
    }

    public function patrolGuardReviews()
    {
        return $this->hasMany(PatrolGuardReview::class);
    }

    public function patrolTasks()
    {
        return $this->hasMany(PatrolVisitTask::class);
    }

    public function patrolWeaponReviews()
    {
        return $this->hasMany(PatrolWeaponReview::class);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->whereIn('role', [self::ROLE_GUARDA, self::ROLE_OMT]);
    }

    public function scopeAssignedToPost(Builder $query, int $postId): Builder
    {
        return $query->whereHas('activePostAssignment', function (Builder $assignmentQuery) use ($postId) {
            $assignmentQuery->where('post_id', $postId)->where('is_active', true);
        });
    }
}
