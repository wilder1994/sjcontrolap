<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkerPostAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_id',
        'post_id',
        'assigned_by',
        'shift_name',
        'start_at',
        'end_at',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'start_at' => 'date',
        'end_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
