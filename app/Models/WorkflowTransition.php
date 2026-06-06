<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowTransition extends Model
{
    use HasFactory;
    protected $fillable = ['court_case_id','from_status','to_status','action','acted_by','comment','meta'];
    protected $casts = [ 'changed_at' => 'datetime','meta' => 'array'];

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class, 'court_case_id');
    }

    public function performedByUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'performed_by');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
