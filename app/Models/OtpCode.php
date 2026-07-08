<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'email',
        'code',
        'expires_at',
        'used',
        'attempts',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used' => 'boolean',
            'attempts' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
