@if($notes->isNotEmpty())
<section class="wf-panel review-anchor" id="review-notes">
    <h2>Dean review notes</h2>
    <ul class="review-notes" role="list">
        @foreach($notes as $note)
            <li>
                <h3>{{ $note->module_code }} · Version {{ $note->plan->version }}</h3>
                <p class="wf-meta">{{ $note->author?->name }} · {{ $note->created_at->format('d M Y') }} · {{ $note->resolved_at ? 'Addressed' : 'Open' }}</p>
                <p>{{ $note->note }}</p>
                @if($note->resolved_at)
                    <p><strong>Response in version {{ $note->resolutionPlan?->version }}</strong><br>{{ $note->resolution }}</p>
                @elseif(auth()->user()->isPD())
                    <form method="POST" action="{{ route('personal-plans.resolve-note', [$application, $note]) }}">
                        @csrf
                        <label>Resolution for {{ $note->module_code }}
                            <textarea name="resolution" maxlength="2000" required rows="3"></textarea>
                        </label>
                        <p class="wf-meta">Save a newer draft first. Your response will be linked to that version for the Dean.</p>
                        <button class="wf-button">Record response</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</section>
@endif
