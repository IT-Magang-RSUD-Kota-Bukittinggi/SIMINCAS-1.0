<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimScanFile extends Model
{
    protected $table = 'claim_scan_files';

    protected $primaryKey = 'scan_id';

    public $timestamps = false;

    protected $fillable = [
        'claim_files_id',
        'verified_status',
        'doc_type',
        'original_filename',
        'storage_bucket',
        'storage_key',
        'mime_type',
        'file_size_bytes',
        'sha256_hash',
        'uploaded_by',
        'uploaded_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function claimFile(): BelongsTo
    {
        return $this->belongsTo(ClaimFile::class, 'claim_files_id', 'claim_files_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'user_id');
    }
}