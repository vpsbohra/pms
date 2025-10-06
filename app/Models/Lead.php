<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    /**
     * Mass assignable attributes
     */
    protected $fillable = [
        'job_title',
        'job_description',
        'client_name',
        'portal',
        'profile',
        'type',
        'status',
        'budget',
        'priority',
        'tech_manager_id',
        'created_by',
        'updated_by',
    ];

    /**
     * Allowed lead types
     */
    public static function allowedTypes(): array
    {
        return ['invite', 'bid'];
    }

    /**
     * Mutator for type
     */
    public function setTypeAttribute($value)
    {
        $value = $value ? strtolower($value) : null;
        if (!in_array($value, self::allowedTypes(), true)) {
            $value = 'invite';
        }
        $this->attributes['type'] = $value;
    }

    // Relationships

    public function techManager()
    {
        return $this->belongsTo(User::class, 'tech_manager_id');
    }

    public function leadCreatedBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function leadUpdatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusChanges()
    {
        return $this->hasMany(LeadStatusChange::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getTotalPaidAttribute()
    {
        return (float) $this->payments()->sum('amount');
    }
}
