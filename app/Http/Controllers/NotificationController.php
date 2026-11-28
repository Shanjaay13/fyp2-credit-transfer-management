<?php

namespace App\Http\Controllers;

use App\Models\{SystemNotification, AuditLog};
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->expectsJson() && !$request->ajax()) return redirect()->route('dashboard');
        $request->validate(['priority'=>'nullable|in:all,unread,normal,high,urgent']);
        $user = $request->user();
        // No role matching or substring fallback: one alert row belongs to one recipient.
        $query = SystemNotification::where('user_id', $user->id);
        $unreadCount = (clone $query)->whereNull('read_at')->count();
        if ($request->priority === 'unread') $query->whereNull('read_at');
        elseif (in_array($request->priority, ['normal','high','urgent'],true)) $query->where('priority',$request->priority);
        $notifications = $query->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")
            ->latest('id')->limit(50)->get()->map(fn ($n) => [
                'id'=>$n->id, 'title'=>$n->title, 'message'=>$n->message, 'type'=>$n->type,
                'priority'=>$n->priority, 'is_read'=>$n->is_read, 'time'=>$n->time,
                'action_url'=>$n->action_url,
            ]);
        // A personal activity feed is not the system-wide audit ledger.
        $feed = AuditLog::where('user_id', $user->id)->latest('id')->limit(30)->get()->map(fn ($log) => [
            'id'=>$log->id, 'action'=>$log->action, 'actor'=>'You',
            'details'=>$log->description, 'description'=>$log->description,
            'time'=>$log->created_at?->diffForHumans(), 'raw_date'=>$log->created_at?->format('d M Y, H:i'),
        ]);
        return response()->json(['notifications'=>$notifications, 'unread_count'=>$unreadCount, 'audit_feed'=>$feed, 'feed'=>$feed]);
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = SystemNotification::where('user_id', $request->user()->id)->findOrFail($id);
        if (!$notification->read_at) $notification->markAsRead();
        return response()->json(['success'=>true]);
    }

    public function markAllAsRead(Request $request)
    {
        SystemNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at'=>now()]);
        return response()->json(['success'=>true]);
    }
}
