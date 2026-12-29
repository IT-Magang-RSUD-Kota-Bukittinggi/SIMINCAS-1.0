<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'unit_id',
    'role_name',
    'username',
    'password_hash',
    'full_name',
    'is_active',
])]
#[Hidden([
    'password_hash',
    'remember_token',
])]
class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_CASEMIX = 'admin_casemix';
    public const ROLE_ADMIN_UNIT = 'admin_unit';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN_CASEMIX,
        self::ROLE_ADMIN_UNIT,
    ];

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role_name, $roles, true);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role_name) {
            self::ROLE_SUPER_ADMIN => 'super-admin.dashboard',
            self::ROLE_ADMIN_CASEMIX => 'casemix.dashboard',
            self::ROLE_ADMIN_UNIT => 'unit.dashboard',
            default => 'dashboard',
        };
    }

    public function unitMenuLabel(): string
    {
        $unitName = trim((string) ($this->unit?->unit_name ?? ''));

        if ($unitName === '') {
            return 'Berkas Unit';
        }

        // Hindari dobel kata "Berkas" jika nama unit sudah diawali "Berkas"
        if (str_starts_with(strtolower($unitName), 'berkas ')) {
            return $unitName;
        }

        return 'Berkas ' . $unitName;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }

    public function submittedClaims(): HasMany
    {
        return $this->hasMany(ClaimFile::class, 'submitted_by', 'user_id');
    }

    public function receivedClaims(): HasMany
    {
        return $this->hasMany(ClaimFile::class, 'received_by', 'user_id');
    }

    public function verifiedClaims(): HasMany
    {
        return $this->hasMany(ClaimFile::class, 'verified_by', 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'recipient_id', 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'user_id');
    }
}