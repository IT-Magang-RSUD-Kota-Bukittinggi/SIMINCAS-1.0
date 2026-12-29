<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimFeedback extends Model
{
    protected $table = 'claim_feedbacks';

    protected $primaryKey = 'feedback_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'claim_files_id',
        'sender_id',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function claimFile(): BelongsTo
    {
        return $this->belongsTo(ClaimFile::class, 'claim_files_id', 'claim_files_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id', 'user_id');
    }
}