<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClaimFile extends Model
{
    protected $table = 'claim_files';

    protected $primaryKey = 'claim_files_id';

    public const CREATED_AT = null;

    protected $fillable = [
        'unit_id',
        'visit_id',
        'no_rm',
        'patient_name',
        'no_sep',
        'guarantor_name',
        'service_date',
        'status',
        'general_note',
        'submitted_by',
        'submitted_at',
        'received_by',
        'received_at',
        'verified_by',
        'verified_at',
        'simrs_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'submitted_at' => 'datetime',
            'received_at' => 'datetime',
            'verified_at' => 'datetime',
            'updated_at' => 'datetime',
            'simrs_synced_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by', 'user_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by', 'user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'user_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(ClaimFileChecklist::class, 'claim_files_id', 'claim_files_id');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(ClaimFeedback::class, 'claim_files_id', 'claim_files_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'claim_files_id', 'claim_files_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'claim_files_id', 'claim_files_id');
    }

    public function scanFiles(): HasMany
    {
        return $this->hasMany(ClaimScanFile::class, 'claim_files_id', 'claim_files_id');
    }
}