<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimFileChecklist extends Model
{
    protected $table = 'claim_file_checklists';

    protected $primaryKey = 'checklist_item_id';

    public const CREATED_AT = null;

    protected $fillable = [
        'claim_files_id',
        'checklist_id',
        'document_name',
        'is_custom',
        'is_checked',
        'missing_reason',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'is_checked' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    public function claimFile(): BelongsTo
    {
        return $this->belongsTo(ClaimFile::class, 'claim_files_id', 'claim_files_id');
    }

    public function masterChecklist(): BelongsTo
    {
        return $this->belongsTo(MasterChecklist::class, 'checklist_id', 'checklist_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'user_id');
    }
}