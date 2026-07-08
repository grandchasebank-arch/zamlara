<?php

namespace App\Models;

use App\Enums\PaymentReceiptFileType;
use App\Enums\PaymentReceiptStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'upgrade_request_id',
        'member_id',
        'file_url',
        'file_type',
        'amount_claimed',
        'member_note',
        'status',
        'admin_note',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'file_type' => PaymentReceiptFileType::class,
            'status' => PaymentReceiptStatus::class,
            'amount_claimed' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function upgradeRequest(): BelongsTo
    {
        return $this->belongsTo(UpgradeRequest::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'reviewed_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'upgrade_request_id' => $this->upgrade_request_id,
            'member_id' => $this->member_id,
            'file_url' => $this->file_url,
            'file_type' => $this->file_type->value,
            'amount_claimed' => $this->amount_claimed,
            'member_note' => $this->member_note,
            'status' => $this->status->value,
            'admin_note' => $this->admin_note,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
        ];
    }
}
