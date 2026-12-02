@if($changes === null)
    <p>The default intake template is unavailable for this comparison.</p>
@elseif(!$changes['rows'])
    <p>There are no modules to compare.</p>
@else
    @php
        $formatTerm = fn (string $term) => \Carbon\CarbonImmutable::createFromFormat('!Y-m', $term)->format('F Y');
        $changedCount = collect($changes['rows'])->filter(fn ($row) => $row['reasons'])->count();
    @endphp
    <p class="wf-meta">{{ $changes['intake'] }}@if($changes['admission']) · {{ $formatTerm($changes['admission']) }} entry @endif
        · {{ $changedCount }} of {{ count($changes['rows']) }} modules changed.
        Estimated dates show the default semester sequence.
    </p>
    <div class="study-plan-comparison table-scroll" role="region" aria-label="Default and personalised study plans" tabindex="0">
        <table>
            <thead><tr>
                <th scope="col">Module</th>
                <th scope="col">Default intake plan</th>
                <th scope="col">Personalised plan</th>
            </tr></thead>
            @foreach(collect($changes['rows'])->groupBy('semester') as $semester => $modules)
            <tbody>
            <tr class="plan-comparison-semester"><th colspan="3" scope="rowgroup">{{ $semester ? 'Semester '.$semester : 'Additional modules' }}</th></tr>
            @foreach($modules as $change)
                <tr @class(['plan-comparison-changed' => $change['reasons']])>
                    <th scope="row">
                        <span class="plan-comparison-code">{{ $change['code'] }} @if($change['credits'] !== null)· {{ $change['credits'] }} {{ Str::plural('credit', $change['credits']) }}@endif</span>
                        {{ $change['name'] }}
                    </th>
                    <td>
                        @if($change['moved'])<small class="plan-comparison-meta">Moved from · Default intake plan</small>@endif
                        @if($change['semester'])<strong>Semester {{ $change['semester'] }}</strong>@endif
                        @if($change['default_terms'])
                            <span class="plan-comparison-meta">{{ implode(' / ', array_map($formatTerm, $change['default_terms'])) }}{{ $change['estimated_term'] ? ' (estimated)' : '' }}</span>
                        @elseif(!$change['in_default'])
                            Outside the default plan
                        @elseif(!$change['semester'])
                            Semester unavailable
                        @endif
                    </td>
                    <td>
                        @if($change['term'])
                            @if($change['moved'])<small class="plan-comparison-meta">Moved to · Personalised plan</small>@endif
                            <strong>{{ $formatTerm($change['term']) }}</strong>
                            @if($change['offering'])<span class="plan-comparison-meta">{{ $change['offering'] }}</span>@endif
                            <span class="plan-comparison-meta">{{ $change['offering_confirmed'] ? 'Confirmed offering' : ($change['projected'] ? 'Projected offering' : 'Offering unverified in saved plan') }}</span>
                        @else
                            <strong>{{ $change['status'] }}</strong>
                        @endif
                        @if($change['reasons'])
                            <ul class="plan-change-tags" role="list">
                                @foreach($change['reasons'] as $reason)
                                    <li class="plan-change-tag {{ Str::slug($reason) }}">{{ $reason }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if($change['credit'] > 0)<span class="plan-comparison-meta">{{ $change['credit'] }} {{ Str::plural('credit', $change['credit']) }} from prior study</span>@endif
                        @if($change['note'])<span class="plan-comparison-meta">{{ $change['note'] }}</span>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
            @endforeach
        </table>
    </div>
@endif
