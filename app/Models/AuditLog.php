<?php

namespace App\Models;

use App\Services\AdminAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    // Disable default Eloquent timestamps as we manage custom created_at timestamp
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'ip_address',
        'created_at',
        'event_group', 'is_important', 'subject_user_id', 'application_id', 'change_details',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'is_important' => 'boolean',
        'change_details' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($log) {
            if (! $log->created_at) {
                $log->created_at = now();
            }
            if (Schema::hasColumn('audit_logs', 'event_group')) {
                foreach (app(AdminAuditTrail::class)->metadata($log->action, $log->description ?? '') as $key => $value) {
                    if (! array_key_exists($key, $log->getAttributes())) {
                        $log->$key = $value;
                    }
                }
            }
        });
    }

    /**
     * Static helper to log an action into audit trail
     */
    public static function log($userId, string $action, string $description = '', ?string $ipAddress = null, array $changes = []): self
    {
        return static::create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $ipAddress ?? (request() ? request()->ip() : null),
        ] + ($changes ? ['change_details' => $changes] : []));
    }

    public static function changes(array $before, array $after): array
    {
        $changes = [];
        foreach ($after as $field => $value) {
            $previous = $before[$field] ?? null;
            if ($previous !== $value) {
                $changes[$field] = ['before' => $previous, 'after' => $value];
            }
        }

        return $changes;
    }

    /**
     * Compatibility alias for details / description
     */
    public function getDetailsAttribute(): ?string
    {
        return $this->description;
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function subject()
    {
        return $this->belongsTo(User::class, 'subject_user_id')->withTrashed();
    }

    public function application()
    {
        return $this->belongsTo(Application::class)->withTrashed();
    }
}
