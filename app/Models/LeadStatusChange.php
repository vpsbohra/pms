<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadStatusChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id', 'from_status', 'to_status', 'changed_by', 'remark'
    ];

    public function lead() {
        return $this->belongsTo(Lead::class);
    }

    public function changer() {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
