<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseDocument extends Model
{
    use HasFactory;
    protected $fillable = ['court_case_id','title','document_type','storage_disk','storage_path','mime_type','size','nextcloud_file_path','nextcloud_share_url','metadata','uploaded_by'];
    protected $casts = ['metadata' => 'array'];

    public function courtCase(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class, 'court_case_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
