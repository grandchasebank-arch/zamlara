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
        'funded_amount',
        'fully_funded',
        'admin_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => UpgradeRequestStatus::class,
            'funded_amount' => 'decimal:2',
            'fully_funded' => 'boolean',
            'reviewed_at' => 'datetime',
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

    public function tierPrice(): float
    {
        if ($this->relationLoaded('toTier') && $this->toTier !== null) {
            return (float) $this->toTier->price;
        }

        return (float) Tier::query()->where('name', $this->to_tier)->value('price');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $tierPrice = $this->tierPrice();
        $walletBalance = $this->relationLoaded('member') && $this->member !== null
            ? $this->member->balanceFloatNum
            : null;
        $shortfall = $walletBalance !== null
            ? max(0, $tierPrice - $walletBalance)
            : max(0, $tierPrice - (float) $this->funded_amount);

        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'from_tier' => $this->from_tier,
            'to_tier' => $this->to_tier,
            'status' => $this->status->value,
            'funded_amount' => $this->funded_amount,
            'fully_funded' => $this->fully_funded,
            'tier_price' => $tierPrice,
            'shortfall' => $shortfall,
            'admin_notes' => $this->admin_notes,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
