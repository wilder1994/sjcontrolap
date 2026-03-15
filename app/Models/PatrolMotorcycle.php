<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolMotorcycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'assigned_user_id',
        'plate',
        'brand',
        'line',
        'model',
        'color',
        'cylinder_capacity',
        'internal_code',
        'soat_expires_at',
        'technical_review_expires_at',
        'ownership_card_file_id',
        'soat_file_id',
        'technical_review_file_id',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'soat_expires_at' => 'date',
        'technical_review_expires_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function ownershipCardFile()
    {
        return $this->belongsTo(File::class, 'ownership_card_file_id');
    }

    public function soatFile()
    {
        return $this->belongsTo(File::class, 'soat_file_id');
    }

    public function technicalReviewFile()
    {
        return $this->belongsTo(File::class, 'technical_review_file_id');
    }

    public function shifts()
    {
        return $this->hasMany(PatrolShift::class);
    }
}
