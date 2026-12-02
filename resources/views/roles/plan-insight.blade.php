<div class="plan-insight" data-plan-insight>
    <form method="post" action="{{ route('personal-plans.insights', [$application, $plan, $mode]) }}">
        @csrf
        <button class="wf-button">{{ $mode === 'revision' ? 'Summarise this revision' : 'Explain this recommended draft' }}</button>
    </form>
    <p role="status" class="wf-meta" data-insight-status></p>
    <div data-insight-result hidden></div>
</div>
@once
    <script src="{{ asset('js/plan-insights.js') }}?v=1" defer></script>
@endonce
