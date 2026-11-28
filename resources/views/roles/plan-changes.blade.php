@if($changes === null)
    <p>The default intake template is unavailable for this comparison.</p>
@elseif(!$changes)
    <p>No module or teaching-track changes were found.</p>
@else
    @php
        $formatTerm = fn (string $term) => \Carbon\CarbonImmutable::createFromFormat('!Y-m', $term)->format('F Y');
    @endphp
    <p class="wf-meta">Only changed modules are shown. Estimated dates follow the standard semester sequence.</p>
    <ul class="plan-change-list" role="list">
        @foreach($changes as $change)
            <li>
                <div class="plan-change-heading">
                    <h3><span>{{ $change['code'] }}</span> {{ $change['name'] }}</h3>
                    <ul class="plan-change-tags" role="list">
                        @foreach($change['reasons'] as $reason)
                            <li class="plan-change-tag {{ Str::slug($reason) }}">{{ $reason }}</li>
                        @endforeach
                    </ul>
                </div>
                <dl class="plan-change-comparison">
                    <div>
                        <dt>{{ $change['moved'] ? 'Moved from · Default intake plan' : 'Default intake plan' }}</dt>
                        <dd>
                            @if($change['semester']) Semester {{ $change['semester'] }} @endif
                            @if($change['default_terms'])
                                <span>{{ implode(' / ', array_map($formatTerm, $change['default_terms'])) }}{{ $change['estimated_term'] ? ' (estimated)' : '' }}</span>
                            @elseif(!$change['semester'])
                                <span>—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>{{ $change['moved'] ? 'Moved to · Personalised plan' : 'Personalised plan' }}</dt>
                        <dd>
                            {{ $change['term'] ? $formatTerm($change['term']) : implode(' · ', $change['reasons']) }}
                            @if($change['offering']) <span>{{ $change['offering'] }}</span> @endif
                            @if($change['credit'] > 0) <span>{{ $change['credit'] }} {{ Str::plural('credit', $change['credit']) }} from prior study in this plan</span> @endif
                            @if($change['note']) <span>{{ $change['note'] }}</span> @endif
                        </dd>
                    </div>
                </dl>
            </li>
        @endforeach
    </ul>
@endif
