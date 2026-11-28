@php
    $hasVerifiedGradedResults = $records->whereIn('source_system',['plo_api','plo_database'])->isNotEmpty();
    $hasAnyVerifiedResults = $records->isNotEmpty();
    $percent = $targetTotalCredits > 0 ? min(100, round($totalCreditsCompleted / $targetTotalCredits * 100)) : 0;
    $performanceData = ['title' => 'GPA and CGPA by semester', 'max' => 4, 'rows' => $performanceRows, 'series' => [['key' => 'gpa', 'label' => 'Semester GPA', 'color' => '#426da9'], ['key' => 'cgpa', 'label' => 'Cumulative CGPA', 'color' => '#258178']]];
    $creditData = ['title' => 'Graduation credit composition', 'unit' => ' credits', 'rows' => [
        ['label' => 'Passed credits excluding exemptions', 'shortLabel' => 'Passed', 'credits' => max(0, $totalCreditsCompleted - $totalExemptedCredits), 'color' => '#426da9'],
        ['label' => 'Transferred or exempted credits', 'shortLabel' => 'Exempt', 'credits' => $totalExemptedCredits, 'color' => '#258178'],
        ['label' => 'Credits remaining', 'shortLabel' => 'Remaining', 'credits' => $pendingCredits, 'color' => '#b5c2d3'],
    ], 'series' => [['key' => 'credits', 'label' => 'Credits']]];
    if (!$hasAnyVerifiedResults) $creditData['rows']=[];
@endphp
<p class="wf-next">Academic progress measures verified results and approved exemptions. Application progress tracks enrollment checks. @if(!$hasVerifiedGradedResults)No source-verified graded results are available yet; GPA is not reported as zero.@endif</p>
<div class="progress-top-grid" style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:20px;margin-bottom:24px;">
    <section class="ds-card" aria-labelledby="progress-chart-title">
        <div class="ds-card-head"><h2 class="ds-card-title" id="progress-chart-title">Academic performance</h2><span class="badge-ds badge-neutral">Verified records</span></div>
        <div class="chart-panel" data-academic-chart="performance-data">
            <div class="chart-controls">
                <label>Measure <select data-chart-series aria-label="Performance measure"><option value="gpa">Semester GPA</option><option value="cgpa">Cumulative CGPA</option></select></label>
                <label>Chart view<select data-chart-mode aria-label="Chart display"><option value="2d">Simple view</option><option value="3d">3D view</option></select></label><label hidden>3D angle <input type="range" data-chart-angle min="10" max="65" value="30" aria-label="Performance chart 3D angle"></label>
            </div>
            <div class="chart-stage"></div>
            <div class="chart-readout" role="status" aria-live="polite">Hover, tap, or focus a bar to inspect a semester.</div>
            <p class="chart-caption">Exempted modules contribute credits without affecting GPA. All recorded graded attempts are included in the weighted averages.</p>
        </div>
    </section>
    <section class="ds-card" aria-labelledby="credit-chart-title">
        <div class="ds-card-head"><h2 class="ds-card-title" id="credit-chart-title">Graduation Credit Completion</h2><span class="badge-ds badge-approved">{{ $targetTotalCredits > 0 ? ($hasAnyVerifiedResults?$percent . '% completed':'Awaiting verified results') : 'Requirement not configured' }}</span></div>
        <div class="chart-panel" data-academic-chart="credit-data">
            <div class="chart-controls"><label>Chart view<select data-chart-mode aria-label="Chart display"><option value="2d">Simple view</option><option value="3d">3D view</option></select></label><label hidden>3D angle <input type="range" data-chart-angle min="10" max="65" value="30" aria-label="Credit chart 3D angle"></label></div>
            <div class="chart-stage"></div>
            <div class="chart-readout" role="status" aria-live="polite">Select a category to inspect its credits.</div>
        </div>
        <dl class="credit-summary">
            <div><dt>Credits completed</dt><dd><strong>{{ $hasAnyVerifiedResults?$totalCreditsCompleted:'Not available yet' }}</strong></dd></div>
            <div><dt>Programme requirement</dt><dd><strong>{{ $targetTotalCredits > 0 ? $targetTotalCredits : 'Not configured' }}</strong></dd></div>
            <div><dt>Remaining</dt><dd><strong>{{ $hasAnyVerifiedResults?$pendingCredits:'Not confirmed yet' }}</strong></dd></div>
            <div><dt>Exempted (EX)</dt><dd><strong>{{ $totalExemptedCredits }}</strong></dd></div>
        </dl>
    </section>
</div>
<script type="application/json" id="performance-data">{!! json_encode($performanceData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script type="application/json" id="credit-data">{!! json_encode($creditData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<section class="ds-card">
    <div class="ds-card-head"><h2 class="ds-card-title">Performance Breakdown</h2></div>
    <div class="ds-table-wrap" tabindex="0" role="region" aria-label="Semester performance data">
        <table class="ds-table"><thead><tr><th>Semester</th><th>Credits attempted</th><th>Credits earned</th><th>Semester GPA</th><th>Cumulative CGPA</th></tr></thead><tbody>
        @forelse($performanceRows as $row)
            <tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['attempted'] }}</td><td>{{ $row['earned'] }}</td><td>{{ number_format($row['gpa'], 2) }}</td><td>{{ number_format($row['cgpa'], 2) }}</td></tr>
        @empty
            <tr><td colspan="5">No graded academic records are available yet. Your results will appear after an official result sync.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</section>
