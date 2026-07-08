<?php

namespace App\Models;

use App\Enums\UpgradeRequestStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UpgradeRequest extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'member_id',
        'reviewed_by',
        'from_tier',
        'to_tier',
        'status',
        'payment_reference',
        'payment_verified',
        'admin_notes',
        'reviewed_at',
        'total_amount',
        'amount_paid',
    ];

    protected function casts(): array
    {
        return [
            'status' => UpgradeRequestStatus::class,
            'payment_verified' => 'boolean',
            'reviewed_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'reviewed_by');
    }

    public function fromTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'from_tier', 'name');
    }

    public function toTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'to_tier', 'name');
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'from_tier' => $this->from_tier,
            'to_tier' => $this->to_tier,
            'status' => $this->status->value,
            'payment_reference' => $this->payment_reference,
            'payment_verified' => $this->payment_verified,
            'admin_notes' => $this->admin_notes,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
            'total_amount' => $this->total_amount,
            'amount_paid' => $this->amount_paid,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
