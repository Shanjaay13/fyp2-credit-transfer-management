@php
    $years = $matrixYears ?? \App\Support\StudyPlanMatrix::years($matrixProposal);
    $editableMatrix = $editableMatrix ?? false;
@endphp
@if(!$years)
<p>No remaining modules are scheduled.</p>
@else
<div class="wf-scroll" tabindex="0" role="region" aria-label="Study plan by year and semester">
    <table class="plan-matrix">
        <caption class="study-plan-matrix-caption">
            @isset($matrixPlanType)
                @include('roles.plan-type-badge', ['planType' => $matrixPlanType])
            @endisset
            <span class="study-plan-matrix-name">{{ $matrixName }}</span>
        </caption>
        @foreach($years as $year => $semesters)
            <tbody>
                <tr>
                    <th scope="row">Year {{ $year + 1 }}</th>
                    @foreach($semesters as $semester)
                        <th scope="col" @if($editableMatrix) data-template-semester="{{ $semester['semester'] }}" @endif>{{ $semester['label'] }}</th><th scope="col" class="plan-credit">Credit</th>
                    @endforeach
                </tr>
                @for($index = 0; $index < max(1, ...array_map(fn ($semester) => count($semester['rows']), $semesters)); $index++)
                    <tr><td></td>
                        @foreach($semesters as $semester)
                            @php($row = $semester['rows'][$index] ?? null)
                            <td @if($editableMatrix) data-template-semester="{{ $semester['semester'] }}" @endif>@if($row)
                                @if($editableMatrix)
                                    <span draggable="true" data-template-module="{{ $row['module']->id }}">{{ $row['code'] }} · {{ $row['name'] }}</span>
                                @else
                                    {{ $row['code'] }} · {{ $row['name'] }}
                                @endif
                                @if(!empty($row['prerequisites']) && isset($matrixYears))<br><small>Prerequisites {{ implode(', ', $row['prerequisites']) }}</small>@endif
                                @if(!empty($row['offerings']))<br><small>Offerings {{ implode(', ', $row['offerings']) }}</small>@endif
                                @if($editableMatrix) @include('roles.template-placement-details', ['module' => $row['module'], 'semesterNo' => $semester['semester'], 'prerequisites' => $row['prerequisites'], 'offerings' => $row['offerings']]) @endif
                                @if(!empty($row['projected']))<br><small class="conditional-label">Projected offering</small>@endif
                                @if(!empty($row['conditional']))<br><small class="prerequisite-warning">Conditional · pass {{ implode(', ', $row['conditional']) }} first</small>@endif
                            @endif</td><td class="plan-credit">{{ $row['credits'] ?? '' }}</td>
                        @endforeach
                    </tr>
                @endfor
                <tr class="plan-matrix-total"><td></td>
                    @foreach($semesters as $semester)
                        <th scope="row">Semester total</th><td class="plan-credit">{{ $semester['credits'] }}</td>
                    @endforeach
                </tr>
            </tbody>
        @endforeach
        <tfoot><tr><th scope="row" colspan="6">Total scheduled credits</th><td class="plan-credit">{{ collect($years)->flatten(1)->sum('credits') }}</td></tr></tfoot>
    </table>
</div>
@endif
