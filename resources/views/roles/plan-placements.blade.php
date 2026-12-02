@php
    $placementErrors = $errors->getBag('placement'.$plan->id);
    $allocations = collect($proposal['allocations']);
    $offerings = collect($plan->inputs['confirmed']['tracks'])->flatMap(fn ($track) => $track['modules'])
        ->whereIn('code', $allocations->pluck('code'))->groupBy('code')
        ->map(fn ($modules) => $modules->pluck('offerings')->flatten()->filter(fn ($term) => $term >= $proposal['start'])->unique()->sort()->values());
    $placements = $allocations->map(function ($row) use ($offerings, $placementErrors) {
        $available = $offerings->get($row['code'], collect());
        $requested = $placementErrors->any() ? ((array) old('term'))[$row['code']] ?? null : null;
        $row['term'] = $available->contains($requested) ? $requested : $row['term'];

        return $row;
    });
    $years = \App\Support\StudyPlanMatrix::years(
        array_replace($proposal, ['allocations' => $placements->all()]),
        $offerings->flatten()->unique()->values()->all()
    );
@endphp
@if($years)
<details class="placement-editor" @if($placementErrors->any()) open @endif>
    <summary>Manually edit study plan</summary>
    <form class="placement-form" method="POST" action="{{ route('personal-plans.edit', [$application, $plan]) }}"
        data-plan-preview="{{ route('personal-plans.preview', [$application, $plan]) }}">
        @csrf
        <p>Drag a module to an available semester, or expand its name to move or lock it. A lock keeps the placement when the planner runs again.</p>
        @if($plan->published_at)
            <p class="wf-meta">Saving starts a revision for review. Students continue to see the published plan.</p>
        @endif
        @if($placementErrors->any())
            <ul class="wf-error" role="alert">
                @foreach($placementErrors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif
        <div role="status" aria-atomic="true" data-plan-feedback></div>
        <div class="wf-scroll placement-board" role="region" aria-label="Edit study plan by year and semester" tabindex="0">
            <div class="placement-matrix-frame">
            <table class="placement-matrix" data-clean-table-ready="true">
                <caption class="study-plan-matrix-caption">
                    @include('roles.plan-type-badge', ['planType' => 'personal'])
                    <span class="study-plan-matrix-name">{{ $application->name }}</span>
                </caption>
                <thead>
                    <tr><th scope="col">Year</th><th scope="col">Semester 1</th><th scope="col">Semester 2</th><th scope="col">Semester 3</th></tr>
                </thead>
                <tbody>
                @foreach($years as $year => $semesters)
                    <tr>
                        <th scope="row">Year {{ $year + 1 }}</th>
                        @foreach($semesters as $slot)
                            @php($term = $slot['term'])
                            @if(!$term)
                                <td class="placement-term"><p class="placement-empty">No teaching term</p></td>
                                @continue
                            @endif
                            <td class="placement-term" data-placement-term="{{ $term }}">
                                <p class="placement-term-heading">{{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $term)->format('M Y') }}</p>
                                <ul class="placement-modules" role="list" data-placement-modules>
                                    @foreach($slot['rows'] as $row)
                                    <li class="placement-module" data-placement-module>
                                        <details>
                                            <summary draggable="true" data-placement-handle>{{ $row['name'] }}</summary>
                                            <div class="placement-module-details">
                                                <p><strong>{{ $row['code'] }}</strong> · {{ $row['credits'] }} {{ Str::plural('credit', $row['credits']) }}</p>
                                                @if(!empty($row['prerequisites']))
                                                    <p>Prerequisites {{ implode(', ', $row['prerequisites']) }}</p>
                                                @endif
                                                <label>Teaching semester
                                                    <select name="term[{{ $row['code'] }}]" aria-label="Teaching term for {{ $row['code'] }}" data-module-term>
                                                        @foreach($offerings->get($row['code'], collect())->concat([$term])->unique()->sort() as $offering)
                                                            <option value="{{ $offering }}" data-status="{{ in_array($offering, $plan->inputs['projected'][$row['code']] ?? [], true) ? 'Projected' : 'Confirmed' }}" @selected($term === $offering)>{{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $offering)->format('M Y') }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <p class="placement-offering-status" data-offering-status>Offering status · {{ in_array($term, $plan->inputs['projected'][$row['code']] ?? [], true) ? 'Projected' : 'Confirmed' }}</p>
                                                <label class="wf-check">
                                                    <input type="checkbox" name="lock[]" value="{{ $row['code'] }}"
                                                        aria-label="Lock placement for {{ $row['code'] }}"
                                                        @checked($placementErrors->any() ? in_array($row['code'], (array) old('lock'), true) : isset($proposal['locked'][$row['code']]))>
                                                    Lock placement
                                                </label>
                                            </div>
                                        </details>
                                    </li>
                                    @endforeach
                                </ul>
                                <p class="placement-empty" data-placement-empty @if($slot['rows']) hidden @endif>No modules assigned</p>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </div>
        <button class="wf-button wf-primary">Save changes for review</button>
    </form>
</details>
@endif
