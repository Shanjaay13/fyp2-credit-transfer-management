@if(!empty($version->proposal['unallocated']))
    <section id="planning-blockers-{{ $version->version }}" class="planning-blockers review-anchor">
        <h3>Placement blockers</h3>
        <p>Term limit {{ $version->proposal['max_credits'] }} credits
            @if(isset($version->inputs['rules']['max_credits']))
                · Set in Programme planning rules
            @elseif($version->version === 1 && $version->proposal['max_credits'] === 2 && Str::startsWith($application->email, 'walkthrough.') && Str::startsWith($application->reference, 'CT-2027-T'))
                · Fictional test setting
            @else
                · Entered when this draft was generated
            @endif
        </p>
        <ul>
            @foreach($version->proposal['unallocated'] as $row)
                @php
                    $guidance = app(\App\Services\StudyPlanBlockers::class)->for($version->inputs, $version->proposal, $row['code']);
                @endphp
                <li>
                    <strong>{{ $row['code'] }} · {{ $row['name'] ?? $row['code'] }}</strong>
                    <p>{{ $guidance['reason'] ?? $row['reason'] }}</p>
                    @if($guidance['available'] ?? null)
                        <p>Possible term with the other placements held fixed · {{ $guidance['available'] }}{{ $guidance['projected'] ? ' (projected)' : ' (confirmed)' }}. Review the full plan before saving.</p>
                    @elseif($guidance['next_confirmed'] ?? null)
                        <p>Next confirmed offering · {{ $guidance['next_confirmed'] }}. Resolve the blocker before using this term.</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
