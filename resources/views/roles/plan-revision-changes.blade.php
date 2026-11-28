<section class="plan-version-changes">
    <h3>Changes from version {{ $baselineVersion->version }} to {{ $plan->version }}</h3>
    <form method="GET" action="{{ route('personal-plans.index', $application).'#study-plan-'.$plan->version }}" class="wf-filters">
        <input type="hidden" name="revision" value="{{ $plan->version }}">
        <label>Earlier version
            <select name="against">
                @foreach($plans->where('version', '<', $plan->version) as $candidate)
                    <option value="{{ $candidate->version }}" @selected($candidate->id === $baselineVersion->id)>Version {{ $candidate->version }}</option>
                @endforeach
            </select>
        </label>
        <button class="wf-button">Compare versions</button>
    </form>
    @if($revisionChanges['settings'] || $revisionChanges['modules'])
        <div class="wf-scroll" tabindex="0" aria-label="Changes between versions">
            <table class="wf-table">
                <thead><tr><th>Changed item</th><th>Version {{ $baselineVersion->version }}</th><th>Version {{ $plan->version }}</th></tr></thead>
                <tbody>
                    @foreach($revisionChanges['settings'] as $change)
                        <tr><th scope="row">{{ $change['label'] }}</th><td>{{ $change['from'] }}</td><td>{{ $change['to'] }}</td></tr>
                    @endforeach
                    @foreach($revisionChanges['modules'] as $change)
                        <tr><th scope="row">{{ $change['code'] }} {{ $change['name'] }}</th>
                            @foreach(['from', 'to'] as $side)
                                <td>{{ $change[$side]['placement'] }}
                                    @if($change['from']['track'] !== $change['to']['track'] && $change[$side]['track'])
                                        <br><small>{{ $offeringNames[$change[$side]['track']] ?? $change[$side]['track'] }}</small>
                                    @endif
                                    @if($change[$side]['lock']) <br><small>Locked</small> @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>These versions have the same planning settings and module placements.</p>
    @endif
</section>
