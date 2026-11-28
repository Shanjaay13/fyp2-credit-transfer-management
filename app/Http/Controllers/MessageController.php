<?php

namespace App\Http\Controllers;

use App\Models\{User, PortalMessage, SystemNotification, AuditLog};
use App\Services\MessageAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    public function index(Request $request, MessageAccess $access)
    {
        $viewer = $request->user();
        $heads = PortalMessage::forUser($viewer)->selectRaw('MAX(id)')->groupBy('thread_id');
        $threads = PortalMessage::whereIn('id', $heads)->with(['sender','recipient'])->latest('id')->paginate(20)->withQueryString();
        $unreadByThread = PortalMessage::where('recipient_id', $viewer->id)->whereNull('read_at')
            ->selectRaw('thread_id, COUNT(*) AS unread_total')->groupBy('thread_id')->pluck('unread_total','thread_id');
        $conversation = collect();
        $selected = null;
        if ($request->filled('thread')) {
            $selected = PortalMessage::forUser($viewer)->where('thread_id', $request->string('thread')->toString())->firstOrFail();
            $conversation = PortalMessage::forUser($viewer)->with(['sender','recipient'])->where('thread_id', $selected->thread_id)->latest('id')->paginate(50,['*'],'message_page')->withQueryString();
        }
        $recipients = $access->recipients($viewer)->orderBy('name')->get(['id','name','role_id','assigned_pic_id']);
        return view('messages.index', compact('threads','conversation','selected','recipients','viewer','unreadByThread'));
    }

    public function store(Request $request, MessageAccess $access)
    {
        $data = $request->validate([
            'recipient_id'=>'required|integer', 'subject'=>'required|string|max:160',
            'body'=>'required|string|max:5000', 'priority'=>'required|in:normal,high,urgent',
            'thread_id'=>'nullable|uuid',
        ]);
        $sender = $request->user();
        $recipient = User::findOrFail($data['recipient_id']);
        abort_unless($access->allows($sender, $recipient), 403);
        abort_if($sender->isStudent() && $data['priority'] === 'urgent', 403, 'Urgent priority is reserved for staff.');
        $threadId = (string) Str::uuid();
        if (!empty($data['thread_id'])) {
            $thread = PortalMessage::forUser($sender)->where('thread_id', $data['thread_id'])->firstOrFail();
            abort_unless(in_array($recipient->id, [$thread->sender_id,$thread->recipient_id]) && $recipient->id !== $sender->id, 403);
            $threadId = $thread->thread_id;
            $data['subject'] = $thread->subject;
        }
        DB::transaction(function () use ($sender, $recipient, $data, $threadId) {
            PortalMessage::create(array_merge($data, ['sender_id'=>$sender->id,'recipient_id'=>$recipient->id,'thread_id'=>$threadId]));
            SystemNotification::create([
                'user_id'=>$recipient->id, 'actor_id'=>$sender->id, 'type'=>'private_message',
                'title'=>'New private message', 'message'=>$sender->name.' sent you a message: '.$data['subject'],
                'priority'=>$data['priority'], 'action_url'=>route('messages.index', ['thread'=>$threadId]),
            ]);
            AuditLog::log($sender->id, 'Sent Private Message', 'Sent a private portal message to account ID '.$recipient->id.'. Message content is not included in the audit log.');
        });
        return redirect()->route('messages.index', ['thread'=>$threadId])->with('success','Private message sent to the selected recipient.');
    }

    public function markRead(Request $request, string $thread)
    {
        PortalMessage::forUser($request->user())->where('thread_id', $thread)->firstOrFail();
        // GET never changes read state. Only the recipient's rows are acknowledged.
        PortalMessage::where('thread_id', $thread)->where('recipient_id', $request->user()->id)->whereNull('read_at')->update(['read_at'=>now()]);
        SystemNotification::where('user_id',$request->user()->id)->where('type','private_message')
            ->where('action_url', route('messages.index', ['thread'=>$thread]))->whereNull('read_at')->update(['read_at'=>now()]);
        return back()->with('success','Conversation marked as read.');
    }
}
