<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolShiftLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_shift_id',
        'recorded_at',
        'latitude',
        'longitude',
        'accuracy',
        'source',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function shift()
    {
        return $this->belongsTo(PatrolShift::class, 'patrol_shift_id');
    }
}
