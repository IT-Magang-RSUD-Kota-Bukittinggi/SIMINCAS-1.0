<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $primaryKey = 'unit_id';

    public $timestamps = false;

    protected $fillable = [
        'unit_code',
        'simrs_unit_code',
        'unit_name',
        'unit_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'unit_id', 'unit_id');
    }
}