@php
    $placementErrors = $errors->getBag('placement'.$plan->id);
    $allocations = collect($proposal['allocations']);
    $offerings = collect($plan->inputs['confirmed']['tracks'])->flatMap(fn ($track) => $track['modules'])
        ->whereIn('code', $allocations->pluck('code'))->groupBy('code')
        ->map(fn ($modules) => $modules->pluck('offerings')->flatten()->filter(fn ($term) => $term >= $proposal['start'])->unique()->sort()->values());
    $placements = $allocations->map(function ($row) use ($offerings, $placementErrors) {
        $available = $offerings->get($row['code'], collect());
        $requested = $placementErrors->any() ? ((array) old('term'))[$row['code']] ?? null : null;
        $row['selected_term'] = $available->contains($requested) ? $requested : $row['term'];
        return $row;
    });
    $terms = $offerings->flatten()->merge($placements->pluck('selected_term'))->unique()->sort();
@endphp
@if($placements->isNotEmpty())
<details class="placement-editor" @if($placementErrors->any()) open @endif>
    <summary>Move modules or lock placements</summary>
    <form class="placement-form" method="POST" action="{{ route('personal-plans.edit', [$application, $plan]) }}"
        data-plan-preview="{{ route('personal-plans.preview', [$application, $plan]) }}">
        @csrf
        <p>Drag a module to an available term or use its teaching term selector. Save the draft to keep checked placements in those terms when you generate the next plan.</p>
        @if($placementErrors->any())
            <ul class="wf-error" role="alert">
                @foreach($placementErrors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif
        <div role="status" aria-atomic="true" data-plan-feedback></div>
        <div class="placement-board">
            @foreach($terms as $term)
                @php
                    $modules = $placements->where('selected_term', $term);
                    $termLabel = \Carbon\CarbonImmutable::createFromFormat('!Y-m', $term)->format('M Y');
                @endphp
                <section class="placement-term" data-placement-term="{{ $term }}">
                    <header class="placement-term-heading">
                        <h3>{{ $termLabel }}</h3>
                        <span><strong data-term-credits>{{ $modules->sum('credits') }}</strong> credits</span>
                    </header>
                    <ul class="placement-modules" role="list" data-placement-modules>
                        @foreach($modules as $row)
                            <li class="placement-module" data-placement-module data-credits="{{ $row['credits'] }}">
                                <div class="placement-module-meta">
                                    <strong>{{ $row['code'] }}</strong>
                                    <span>{{ $row['credits'] }} {{ Str::plural('credit', $row['credits']) }}</span>
                                    <span class="placement-drag" draggable="true" data-placement-handle aria-hidden="true">Drag</span>
                                </div>
                                <h4>{{ $row['name'] }}</h4>
                                <label>Teaching term
                                    <select name="term[{{ $row['code'] }}]" aria-label="Teaching term for {{ $row['code'] }}" data-module-term>
                                        @foreach($offerings->get($row['code'], collect())->concat([$row['term']])->unique()->sort() as $offering)
                                            <option value="{{ $offering }}" data-status="{{ in_array($offering, $plan->inputs['projected'][$row['code']] ?? [], true) ? 'Projected' : 'Confirmed' }}" @selected($row['selected_term'] === $offering)>{{ $offering }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <p class="placement-offering-status" data-offering-status>Offering status: {{ in_array($row['selected_term'], $plan->inputs['projected'][$row['code']] ?? [], true) ? 'Projected' : 'Confirmed' }}</p>
                                <label class="wf-check">
                                    <input type="checkbox" name="lock[]" value="{{ $row['code'] }}"
                                        aria-label="Lock placement for {{ $row['code'] }}"
                                        @checked($placementErrors->any() ? in_array($row['code'], (array) old('lock'), true) : isset($proposal['locked'][$row['code']]))>
                                    Lock placement
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <p class="placement-empty" data-placement-empty @if($modules->isNotEmpty()) hidden @endif>No modules assigned</p>
                </section>
            @endforeach
        </div>
        <button class="wf-button">Validate changes and save new draft</button>
    </form>
</details>
@endif
