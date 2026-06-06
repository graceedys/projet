<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory;

    protected $table = 'people';

    protected $fillable = [
        'person_type',
        'reference_category',
        'first_name',
        'last_name',
        'other_names',
        'organization_name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'display_name',
    ];

    public function getDisplayNameAttribute(): string
    {
        /*if (($this->person_type ?? 'individual') === 'organization') {
            return $this->organization_name ?: ('Organisation #' . $this->id);
        }

        $fullName = trim(implode(' ', array_filter([
            $this->first_name,
            $this->other_names,
            $this->last_name,
        ])));

        return $fullName !== '' ? $fullName : ('Personne #' . $this->id);*/

        if (!empty($this->organization_name)) {
            return $this->organization_name;
        }

        $fullName = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));

        if ($fullName !== '') {
            return $fullName;
        }

        return 'Personne #' . $this->id;

    }
}