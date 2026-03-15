<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatrolWeaponReviewPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_weapon_review_id',
        'file_id',
        'description',
    ];

    public function review()
    {
        return $this->belongsTo(PatrolWeaponReview::class, 'patrol_weapon_review_id');
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
