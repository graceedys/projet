<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'court_case_id', 'user_id', 'type', 'title', 'message', 'payload', 'is_read', 'sent_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function courtCase()
    {
        return $this->belongsTo(\App\Models\CourtCase::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
