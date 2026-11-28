@extends('layouts.app')

@section('title', 'Master Study Plan Inspection (View Only)')

@section('breadcrumbs')
    <li>
        <a href="{{ route('lecturer.dashboard') }}">Lecturer Portal</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li>
        <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}">Master Study Plans</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li aria-current="page">{{ $studyPlan->program_code }} - {{ $studyPlan->track }}</li>
@endsection

@section('content')

<div class="flex-between" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}" class="btn btn-secondary" style="padding: 0.4rem 0.75rem;">
                <span class="material-symbols-outlined" style="font-size: 18px;">arrow_back</span>
                <span>Back to Plans</span>
            </a>
            <h1 style="margin: 0;">{{ $studyPlan->program_code }} &mdash; {{ $studyPlan->track }}</h1>
        </div>
        <p class="page-subtitle" style="margin: 0.35rem 0 0 0;">
            Academic Cohort: {{ $studyPlan->year }} &bull; Track: {{ $studyPlan->track }} &bull; Total Modules: {{ $studyPlan->modules->count() }} &bull; Total Credits: {{ $studyPlan->modules->sum('credit_hours') }} Cr
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 0.75rem;">
        <span class="badge badge-secondary" style="padding: 0.45rem 0.85rem; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.4rem;">
            <span class="material-symbols-outlined" style="font-size: 16px;">visibility</span>
            <span>View-Only Inspection</span>
        </span>
    </div>
</div>

<!-- 3x3 MATRIX VISUAL INSPECTION -->
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-title flex-between">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span class="material-symbols-outlined" style="color: var(--primary);">grid_on</span>
            <span>3 &times; 3 Curriculum Matrix (9 Semesters Over 3 Years)</span>
        </div>
        <span class="badge badge-info">{{ $matrix['grand_total_credits'] ?? $studyPlan->modules->sum('credit_hours') }} Total Credits</span>
    </div>

    @foreach($matrix['years'] as $yearNum => $yData)
        <div style="margin-bottom: 1.75rem; border: 1px solid var(--border); border-radius: 12px; overflow: hidden; background: var(--surface);">
            <div style="background: var(--surface-2); padding: 0.75rem 1.25rem; font-weight: 700; font-size: 0.95rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                <span>Year {{ $yearNum }}</span>
                <span style="font-size: 0.85rem; color: var(--on-surface-variant); font-weight: 500;">Year Credits: {{ $yData['year_credits'] ?? 0 }} Cr</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); border-bottom: 1px solid var(--border); background: #f8fafc; font-weight: 600; font-size: 0.85rem;">
                <div style="padding: 0.65rem 1rem; border-right: 1px solid var(--border);">
                    <div>Semester {{ ($yearNum - 1) * 3 + 1 }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary); font-weight: normal;">{{ $yData['sem1_label'] }} &bull; {{ $yData['sem1_credits'] }} Cr</div>
                </div>
                <div style="padding: 0.65rem 1rem; border-right: 1px solid var(--border);">
                    <div>Semester {{ ($yearNum - 1) * 3 + 2 }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary); font-weight: normal;">{{ $yData['sem2_label'] }} &bull; {{ $yData['sem2_credits'] }} Cr</div>
                </div>
                <div style="padding: 0.65rem 1rem;">
                    <div>Semester {{ ($yearNum - 1) * 3 + 3 }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary); font-weight: normal;">{{ $yData['sem3_label'] }} &bull; {{ $yData['sem3_credits'] }} Cr</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); divide-x: 1px solid var(--border);">
                @php
                    $s1Mods = $studyPlan->modules->filter(fn($m) => $m->pivot->semester_no == (($yearNum - 1) * 3 + 1))->values();
                    $s2Mods = $studyPlan->modules->filter(fn($m) => $m->pivot->semester_no == (($yearNum - 1) * 3 + 2))->values();
                    $s3Mods = $studyPlan->modules->filter(fn($m) => $m->pivot->semester_no == (($yearNum - 1) * 3 + 3))->values();
                @endphp

                <!-- Col 1 -->
                <div style="padding: 0.75rem; border-right: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.5rem; min-height: 120px;">
                    @forelse($s1Mods as $mod)
                        <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.6rem 0.75rem; background: var(--surface);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.4rem;">
                                <code>{{ $mod->module_code }}</code>
                                <span class="badge badge-secondary" style="font-size: 0.7rem;">{{ $mod->credit_hours }} Cr</span>
                            </div>
                            <div style="font-weight: 600; font-size: 0.85rem; margin-top: 0.25rem;">{{ $mod->module_name }}</div>
                            @if($mod->classification)
                                <div style="font-size: 0.72rem; color: var(--primary); margin-top: 0.2rem;">{{ $mod->classification->name }}</div>
                            @endif
                            @if($mod->prerequisite)
                                <div style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 0.2rem;">Prereq: {{ $mod->prerequisite->module_code }}</div>
                            @endif
                        </div>
                    @empty
                        <div style="color: var(--text-secondary); font-size: 0.8rem; font-style: italic; padding: 0.5rem;">No modules scheduled</div>
                    @endforelse
                </div>

                <!-- Col 2 -->
                <div style="padding: 0.75rem; border-right: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.5rem; min-height: 120px;">
                    @forelse($s2Mods as $mod)
                        <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.6rem 0.75rem; background: var(--surface);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.4rem;">
                                <code>{{ $mod->module_code }}</code>
                                <span class="badge badge-secondary" style="font-size: 0.7rem;">{{ $mod->credit_hours }} Cr</span>
                            </div>
                            <div style="font-weight: 600; font-size: 0.85rem; margin-top: 0.25rem;">{{ $mod->module_name }}</div>
                            @if($mod->classification)
                                <div style="font-size: 0.72rem; color: var(--primary); margin-top: 0.2rem;">{{ $mod->classification->name }}</div>
                            @endif
                            @if($mod->prerequisite)
                                <div style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 0.2rem;">Prereq: {{ $mod->prerequisite->module_code }}</div>
                            @endif
                        </div>
                    @empty
                        <div style="color: var(--text-secondary); font-size: 0.8rem; font-style: italic; padding: 0.5rem;">No modules scheduled</div>
                    @endforelse
                </div>

                <!-- Col 3 -->
                <div style="padding: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem; min-height: 120px;">
                    @forelse($s3Mods as $mod)
                        <div style="border: 1px solid var(--border); border-radius: 8px; padding: 0.6rem 0.75rem; background: var(--surface);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.4rem;">
                                <code>{{ $mod->module_code }}</code>
                                <span class="badge badge-secondary" style="font-size: 0.7rem;">{{ $mod->credit_hours }} Cr</span>
                            </div>
                            <div style="font-weight: 600; font-size: 0.85rem; margin-top: 0.25rem;">{{ $mod->module_name }}</div>
                            @if($mod->classification)
                                <div style="font-size: 0.72rem; color: var(--primary); margin-top: 0.2rem;">{{ $mod->classification->name }}</div>
                            @endif
                            @if($mod->prerequisite)
                                <div style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 0.2rem;">Prereq: {{ $mod->prerequisite->module_code }}</div>
                            @endif
                        </div>
                    @empty
                        <div style="color: var(--text-secondary); font-size: 0.8rem; font-style: italic; padding: 0.5rem;">No modules scheduled</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- ALL MODULES ITEMIZED LIST -->
<div class="card">
    <div class="card-title">Itemized Modules Directory ({{ $studyPlan->modules->count() }} Modules)</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px;">Sem</th>
                    <th style="width: 120px;">Code</th>
                    <th>Module Name</th>
                    <th>Classification</th>
                    <th>Credits</th>
                    <th>Prerequisite</th>
                </tr>
            </thead>
            <tbody>
                @foreach($studyPlan->modules->sortBy('pivot.semester_no') as $m)
                    <tr>
                        <td><span class="badge badge-info" style="font-size: 0.75rem;">Sem {{ $m->pivot->semester_no }}</span></td>
                        <td><code>{{ $m->module_code }}</code></td>
                        <td style="font-weight: 600;">{{ $m->module_name }}</td>
                        <td>{{ $m->classification->name ?? '-' }}</td>
                        <td><strong>{{ $m->credit_hours }}</strong> Cr</td>
                        <td>{{ $m->prerequisite ? ($m->prerequisite->module_code . ' (' . $m->prerequisite->module_name . ')') : 'None' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection
