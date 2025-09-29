<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FreelancerProfile extends Model
{
    use HasFactory;

    protected $table = 'profiles';
    protected $fillable = ['name', 'status'];

    protected $casts = [
        'status' => 'boolean', // 1 = active, 0 = inactive
    ];

    const ACTIVE   = 1;
    const INACTIVE = 0;

    public function scopeActive($q) { return $q->where('status', self::ACTIVE); }
}
