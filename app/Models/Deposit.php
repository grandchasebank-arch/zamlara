<?php

namespace App\Models;

use App\Enums\DepositMethod;
use App\States\Deposit\DepositState;
use App\Support\DepositReference;
use Database\Factories\DepositFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\ModelStates\HasStates;

class Deposit extends Model
{
    /** @use HasFactory<DepositFactory> */
    use HasFactory, HasStates, HasUuids;

    protected $fillable = [
        'member_id',
        'amount',
        'method',
        'proof_path',
        'reference',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'open_slot',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => DepositMethod::class,
            'status' => DepositState::class,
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

    public function isImageProof(): bool
    {
        $extension = strtolower(pathinfo($this->proof_path, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function proofUrl(): ?string
    {
        if (blank($this->proof_path)) {
            return null;
        }

        $disk = Storage::disk(config('deposits.disk', 'deposits'));

        if (! $disk->exists($this->proof_path)) {
            return null;
        }

        // Local private disks do not support temporaryUrl(); serve via admin route.
        return route('admin.deposits.proof', $this);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        if (blank($this->reference)) {
            $this->forceFill([
                'reference' => DepositReference::generate(),
            ])->saveQuietly();
        }

        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'amount' => $this->amount,
            'method' => $this->method->value,
            'method_label' => $this->method->label(),
            'method_icon' => $this->method->icon(),
            'reference' => $this->reference,
            'status' => $this->status->getValue(),
            'admin_note' => $this->admin_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
