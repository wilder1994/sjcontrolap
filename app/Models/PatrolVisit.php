<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_shift_id',
        'client_id',
        'post_id',
        'arrived_at',
        'departed_at',
        'latitude',
        'longitude',
        'address_snapshot',
        'general_notes',
        'vulnerabilities',
    ];

    protected $casts = [
        'arrived_at' => 'datetime',
        'departed_at' => 'datetime',
    ];

    public function shift()
    {
        return $this->belongsTo(PatrolShift::class, 'patrol_shift_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function guardReviews()
    {
        return $this->hasMany(PatrolGuardReview::class)->latest('reviewed_at');
    }

    public function tasks()
    {
        return $this->hasMany(PatrolVisitTask::class)->latest('completed_at');
    }

    public function weaponReviews()
    {
        return $this->hasMany(PatrolWeaponReview::class)->latest('reviewed_at');
    }

    public function isClosed(): bool
    {
        return !is_null($this->departed_at);
    }

    public function assignedOperationalWorkers()
    {
        return Worker::query()
            ->where('client_id', $this->client_id)
            ->operational()
            ->assignedToPost($this->post_id);
    }

    public function requiredGuardReviewCount(): int
    {
        return max(1, $this->assignedOperationalWorkers()->count());
    }

    public function guardReviewCount(): int
    {
        return $this->relationLoaded('guardReviews')
            ? $this->guardReviews->count()
            : $this->guardReviews()->count();
    }

    public function missingGuardReviewCount(): int
    {
        return max(0, $this->requiredGuardReviewCount() - $this->guardReviewCount());
    }

    public function hasRequiredGuardReviews(): bool
    {
        return $this->missingGuardReviewCount() === 0;
    }
}
