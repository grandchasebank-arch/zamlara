<?php

namespace App\Models;

use App\Enums\MemberClearance;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Support\AvatarStorage;
use App\Support\MemberName;
use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Interfaces\WalletFloat;
use Bavix\Wallet\Traits\HasWalletFloat;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Member extends Model implements Wallet, WalletFloat
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUuids, HasWalletFloat;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'badge_id',
        'email',
        'name',
        'first_name',
        'last_name',
        'tier',
        'status',
        'role',
        'clearance',
        'title',
        'location',
        'member_since',
        'avatar_url',
        'display_level',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tier' => 'Explorer',
        'status' => MemberStatus::Inactive,
        'role' => MemberRole::Member,
        'clearance' => MemberClearance::Internal,
        'display_level' => 'Level 1 Applicant',
    ];

    protected function casts(): array
    {
        return [
            'member_since' => 'date',
            'status' => MemberStatus::class,
            'role' => MemberRole::class,
            'clearance' => MemberClearance::class,
        ];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => AvatarStorage::publicUrl($value),
            set: fn (?string $value): ?string => AvatarStorage::normalizeStoredPath($value),
        );
    }

    protected static function booted(): void
    {
        static::saving(function (Member $member): void {
            if (blank($member->first_name) && filled($member->name)) {
                $parts = MemberName::split($member->name);
                $member->first_name = $parts['first_name'] !== '' ? $parts['first_name'] : 'Member';
                $member->last_name = $parts['last_name'];
            }

            if ($member->isDirty(['first_name', 'last_name']) || blank($member->name)) {
                $member->name = MemberName::join(
                    (string) $member->first_name,
                    (string) $member->last_name,
                );
            }

            if (! $member->isDirty('tier')) {
                return;
            }

            $label = DB::table('tiers')->where('name', $member->tier)->value('label');

            if ($label !== null) {
                $member->display_level = $label;
            }
        });

        static::deleting(function (Member $member): void {
            $memberId = $member->id;

            UpgradeRequest::query()->where('reviewed_by', $memberId)->update(['reviewed_by' => null]);
            PaymentReceipt::query()->where('reviewed_by', $memberId)->update(['reviewed_by' => null]);
            TierChangeHistory::query()->where('changed_by', $memberId)->update(['changed_by' => null]);
            MemberFeatureOverride::query()->where('set_by', $memberId)->update(['set_by' => null]);

            $member->upgradeRequests()->each(function (UpgradeRequest $upgradeRequest): void {
                $upgradeRequest->paymentReceipts()->delete();
                $upgradeRequest->delete();
            });

            $member->notifications()->delete();
            $member->eventBookings()->delete();
            $member->profitDistributions()->delete();
            $member->featureOverrides()->delete();
            $member->tierChangeHistory()->delete();
            $member->deposits()->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function currentTier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'tier', 'name');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function upgradeRequests(): HasMany
    {
        return $this->hasMany(UpgradeRequest::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class);
    }

    public function profitDistributions(): HasMany
    {
        return $this->hasMany(ProfitDistribution::class);
    }

    public function eventBookings(): HasMany
    {
        return $this->hasMany(EventBooking::class);
    }

    public function tierChangeHistory(): HasMany
    {
        return $this->hasMany(TierChangeHistory::class);
    }

    public function featureOverrides(): HasMany
    {
        return $this->hasMany(MemberFeatureOverride::class);
    }

    public function reviewedUpgradeRequests(): HasMany
    {
        return $this->hasMany(UpgradeRequest::class, 'reviewed_by');
    }

    public function reviewedPaymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class, 'reviewed_by');
    }

    public function isAdmin(): bool
    {
        $email = $this->email ?: $this->user?->email;

        if (blank($email)) {
            return false;
        }

        return Admin::query()
            ->where('email', $email)
            ->where('status', 'active')
            ->exists();
    }

    public function isActive(): bool
    {
        return $this->status === MemberStatus::Active;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'tier' => $this->tier,
            'status' => $this->status->value,
            'role' => $this->role->value,
            'clearance' => $this->clearance->value,
            'title' => $this->title,
            'location' => $this->location,
            'member_since' => $this->member_since?->toDateString(),
            'avatar_url' => $this->avatar_url,
            'display_level' => $this->display_level,
            'wallet_balance' => $this->balanceFloatNum,
            'badge_id' => $this->badge_id,
            'badge' => $this->relationLoaded('badge') ? $this->badge?->toApiArray() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
