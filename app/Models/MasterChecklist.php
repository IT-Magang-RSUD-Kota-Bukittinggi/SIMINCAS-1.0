<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterChecklist extends Model
{
    protected $table = 'master_checklists';

    protected $primaryKey = 'checklist_id';

    public $timestamps = false;

    protected $fillable = [
        'unit_type',
        'document_name',
        'is_mandatory',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClaimFileChecklist::class, 'checklist_id', 'checklist_id');
    }
}