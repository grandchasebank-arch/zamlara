<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'app_notifications';

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'type',
        'icon',
        'title',
        'message',
        'read',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'kind' => $this->type,
            'icon' => $this->icon,
            'title' => $this->title,
            'message' => $this->message,
            'unread' => ! $this->read,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
