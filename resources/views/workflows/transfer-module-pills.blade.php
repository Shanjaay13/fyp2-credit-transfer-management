<div class="module-pills">
    @foreach($modules as $row)
        <details class="module-pill">
            <summary>{{ collect([$row->source_code, $row->source_title])->filter()->implode(' · ') ?: 'Transferred module' }}</summary>
            <div class="module-pill-content">
                <dl class="wf-grid">
                    <div><dt>Original credits</dt><dd>{{ $row->source_credits }}</dd></div>
                    <div><dt>Original grade and scale</dt><dd>{{ $row->source_grade }} · {{ $row->source_scale }}</dd></div>
                    <div><dt>Target university module</dt><dd>{{ $row->module ? $row->module->module_code.' · '.$row->module->module_name : 'Unmapped' }}</dd></div>
                    <div><dt>Mapped grade</dt><dd>{{ $row->mapped_grade }}</dd></div>
                    <div><dt>Recognition type</dt><dd>{{ str_replace('_', ' ', $row->credit_kind ?? 'unresolved') }}</dd></div>
                    <div><dt>Recommended credits</dt><dd>{{ $row->exempted_credits ?? 'Not recorded' }}</dd></div>
                    <div><dt>Decision</dt><dd>{{ ['recommend' => 'Recommended exemption', 'decline' => 'Rejected', 'clarify' => 'Pending further information'][$row->decision] ?? $row->decision }}</dd></div>
                </dl>
                @if($row->additional_sources)
                    <h4>Combined prior modules</h4>
                    <ul>@foreach($row->additional_sources as $source)
                        <li>{{ $source['source_code'] }} · {{ $source['source_title'] }} · {{ $source['source_credits'] ?? 'Credits pending' }} · {{ $source['source_grade'] ?? 'Grade pending' }} {{ $source['source_scale'] ?? '' }}</li>
                    @endforeach</ul>
                @endif
                <p>{{ $row->rationale }}</p>
            </div>
        </details>
    @endforeach
</div>
