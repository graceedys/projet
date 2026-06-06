<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'chamber_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'employee_number',
        'password',
        'nextcloud_username',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'full_name',
        'role_name',
        'current_chamber_name',
        'display_name',
        'role_code',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    public function workflowNotifications()
    {
        return $this->hasMany(\App\Models\WorkflowNotification::class);
    }

    public function scopeWithRoleCode($query, $code)
    {
        return $query->whereHas('role', function ($q) use ($code) {
            $q->where('code', $code);
        });
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }

    public function getDisplayNameAttribute(): string
    {
        $fullName = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));

        return $fullName !== '' ? $fullName : ($this->email ?? ('User #' . $this->id));
    }

    public function getRoleNameAttribute(): ?string
    {
        return $this->role?->name;
    }

    public function getRoleCodeAttribute(): ?string
    {
        return $this->role?->code;
    }

    public function getCurrentChamberNameAttribute(): ?string
    {
        return $this->chamber?->name;
    }
}