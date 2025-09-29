<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_title','job_description','client_name','portal','profile','type',
        'status','tech_manager_id','created_by','updated_by'
    ];

    // No casts for type anymore

    public static function allowedTypes(): array
    {
        return ['invite', 'bid'];
    }

    public function setTypeAttribute($value)
    {
        $value = $value ? strtolower($value) : null;
        if (!in_array($value, self::allowedTypes(), true)) {
            // Default/fallback if you prefer:
            $value = 'invite';
        }
        $this->attributes['type'] = $value;
    }

    public function techManager() {
        return $this->belongsTo(User::class, 'tech_manager_id');
    }

    public function statusChanges() {
        return $this->hasMany(LeadStatusChange::class);
    }

    public function leadCreatedBy() {
        return $this->belongsTo(User::class, 'created_by');
    }
}
