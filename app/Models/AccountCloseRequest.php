<?php

namespace App\Models;

use App\Enums\AccountCloseRequestStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountCloseRequest extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'member_id',
        'note',
        'status',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AccountCloseRequestStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function isPending(): bool
    {
        return $this->status === AccountCloseRequestStatus::Pending;
    }
}
