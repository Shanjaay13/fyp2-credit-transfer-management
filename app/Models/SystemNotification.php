<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemNotification extends Model
{
    protected $fillable = [
        'user_id',
        'role_target',
        'actor_id',
        'title',
        'message',
        'type',
        'metadata',
        'read_at',
        'priority',
        'action_url',
    ];

    protected $casts = [
        'metadata' => 'array',
        'read_at' => 'datetime',
    ];

    protected $appends = [
        'is_read',
        'time',
    ];

    protected static function booted(): void
    {
        static::creating(function ($notification) {
            if (!$notification->user_id) throw new \InvalidArgumentException('A notification must have one explicit recipient.');
            if (!in_array($notification->priority, ['normal', 'high', 'urgent'], true)) {
                $notification->priority = in_array($notification->type, ['info_request','request_info','credit_transfer','rejection']) ? 'high' : 'normal';
            }
            // Do not expand legacy role targets into a broadcast. Writers must supply a recipient.
        });
    }

    public function getIsReadAttribute(): bool
    {
        return !is_null($this->read_at);
    }

    public function getTimeAttribute(): string
    {
        return $this->created_at ? $this->created_at->diffForHumans() : 'Recently';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function markAsRead()
    {
        $this->update(['read_at' => now()]);
    }
}
