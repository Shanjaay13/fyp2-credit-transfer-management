<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalMessage extends Model
{
    protected $fillable = ['thread_id','sender_id','recipient_id','subject','body','priority','read_at'];
    protected function casts(): array { return ['read_at'=>'datetime']; }
    public function sender() { return $this->belongsTo(User::class, 'sender_id')->withTrashed(); }
    public function recipient() { return $this->belongsTo(User::class, 'recipient_id')->withTrashed(); }
    public function scopeForUser($query, User $user) {
        return $query->where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id));
    }
}
