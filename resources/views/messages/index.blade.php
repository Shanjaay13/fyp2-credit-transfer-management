@extends('layouts.app')
@section('title', 'Private Messages')
@section('content')
<link rel="stylesheet" href="{{ asset('css/communications.css') }}?v=20261027a">
<div class="communications">
    <header class="comm-heading"><div><p class="comm-eyebrow">YOUR PRIVATE WORKSPACE</p><h1>Messages</h1><p>Contact an eligible staff member or reply to your assigned conversations.</p></div><a href="{{ route('help').'#private-messages' }}" class="comm-button">Messaging help</a></header>
    <aside class="comm-notice">Only the sender and selected recipient can open a conversation. Students can contact their assigned PIC and administration support. Messages stay inside this portal; no email is sent.</aside>
    @if($errors->any())<div class="comm-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="comm-layout">
        <section class="comm-panel" aria-labelledby="inbox-title"><header><h2 id="inbox-title">Conversations</h2><span>{{ $threads->total() }}</span></header>
            <div class="comm-thread-list">
                @forelse($threads as $last)
                    @php($threadId = $last->thread_id)
                    @php($other = $last->sender_id === $viewer->id ? $last->recipient : $last->sender)
                    @php($unread = $unreadByThread[$threadId] ?? 0)
                    <a href="{{ route('messages.index', ['thread'=>$threadId]) }}" class="comm-thread {{ $selected?->thread_id === $threadId ? 'is-selected' : '' }}">
                        <span class="comm-thread-meta"><strong>{{ $other?->name ?? 'Archived account' }}</strong>@if($unread)<span class="comm-unread">{{ $unread }} unread</span>@endif</span>
                        <span>{{ $last->subject }}</span><small>{{ $last->created_at->format('d M Y, H:i') }} · {{ ucfirst($last->priority) }} priority</small>
                    </a>
                @empty<p class="comm-empty">No conversations yet. Use New message to contact an eligible recipient.</p>@endforelse
            </div>
            <div class="comm-pagination">@include('messages.pagination', ['pages'=>$threads, 'label'=>'Conversation list', 'previous'=>'Previous', 'next'=>'Next'])</div>
        </section>
        <div class="comm-main">
            @if($selected)
                <section class="comm-panel" aria-labelledby="conversation-title"><header><h2 id="conversation-title">{{ $selected->subject }}</h2><form method="POST" action="{{ route('messages.read', $selected->thread_id) }}">@csrf<button class="comm-button" type="submit">Mark conversation read</button></form></header>
                    <div class="comm-messages">
                        @foreach($conversation->getCollection()->reverse() as $message)<article class="comm-message {{ $message->sender_id === $viewer->id ? 'is-mine' : '' }}"><div class="comm-message-meta"><strong>{{ $message->sender_id === $viewer->id ? 'You' : ($message->sender?->name ?? 'Archived account') }}</strong><span class="comm-priority priority-{{ $message->priority }}">{{ ucfirst($message->priority) }}</span></div><p>{{ $message->body }}</p><small>{{ $message->created_at->format('d M Y, H:i') }} · {{ $message->read_at ? 'Read' : 'Unread' }}</small></article>@endforeach
                    </div>
                    <div class="comm-pagination">@include('messages.pagination', ['pages'=>$conversation, 'label'=>'Message history', 'previous'=>'Newer messages', 'next'=>'Earlier messages'])</div>
                    @php($replyTo = $selected->sender_id === $viewer->id ? $selected->recipient_id : $selected->sender_id)
                    @if($recipients->contains('id', $replyTo))
                        <form class="comm-compose" method="POST" action="{{ route('messages.store') }}">@csrf
                            <input type="hidden" name="thread_id" value="{{ $selected->thread_id }}"><input type="hidden" name="recipient_id" value="{{ $replyTo }}"><input type="hidden" name="subject" value="{{ $selected->subject }}">
                            <label for="reply-body">Reply<textarea id="reply-body" name="body" rows="4" required maxlength="5000" placeholder="Write your reply…">{{ old('thread_id') === $selected->thread_id ? old('body') : '' }}</textarea></label>
                            <div class="comm-compose-actions"><label for="reply-priority">Priority<select id="reply-priority" name="priority"><option value="normal">Normal</option><option value="high">High — action required</option>@unless($viewer->isStudent())<option value="urgent">Urgent — time-sensitive</option>@endunless</select></label><button class="comm-button comm-primary" type="submit">Send reply</button></div>
                        </form>
                    @else<p class="comm-empty">This conversation is retained for reference. The recipient is no longer eligible for new messages; contact administration if you need help.</p>@endif
                </section>
            @endif
            <details class="comm-panel comm-new" @if(!$selected || old('recipient_id')) open @endif><summary>New message<span class="material-symbols-outlined" aria-hidden="true">edit_square</span></summary>
                @if($recipients->isNotEmpty())<form class="comm-compose" method="POST" action="{{ route('messages.store') }}">@csrf
                    <label for="message-recipient">Recipient<select id="message-recipient" name="recipient_id" required><option value="">Choose one recipient</option>@foreach($recipients as $person)<option value="{{ $person->id }}" @selected(old('recipient_id') == $person->id)>{{ $person->name }}</option>@endforeach</select></label>
                    <label for="message-subject">Subject<input id="message-subject" name="subject" required maxlength="160" value="{{ old('subject') }}" placeholder="What do you need help with?"></label>
                    <label for="message-body">Message<textarea id="message-body" name="body" required maxlength="5000" rows="6" placeholder="Explain the question and the page or action involved. Do not include passwords.">{{ old('body') }}</textarea></label>
                    <div class="comm-compose-actions"><label for="message-priority">Priority<select id="message-priority" name="priority"><option value="normal">Normal</option><option value="high">High — action required</option>@unless($viewer->isStudent())<option value="urgent">Urgent — time-sensitive</option>@endunless</select></label><button class="comm-button comm-primary" type="submit">Send private message</button></div>
                    <p class="comm-small">Maximum 5,000 characters. The recipient receives an in-app alert. Urgent priority is reserved for staff; it does not guarantee an immediate reply.</p>
                </form>@else<p class="comm-empty">No eligible recipients are configured. Ask administration to assign your PIC or create a support account.</p>@endif
            </details>
        </div>
    </div>
</div>
@endsection
