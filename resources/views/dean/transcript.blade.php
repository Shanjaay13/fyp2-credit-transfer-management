@extends('layouts.app')

@section('title', 'Student Transcript Audit')

@section('breadcrumbs')
    <li>
        <a href="{{ route('dean.dashboard') }}">Dean Portal</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li>
        <a href="{{ route('dean.dashboard', ['view' => 'students']) }}">Student Directory</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li aria-current="page">Transcript Audit: {{ $student->name }}</li>
@endsection

@section('content')
<div class="flex-between" style="margin-bottom: 2rem;">
    <div>
        <a href="{{ route('dean.dashboard') }}" class="btn btn-secondary" style="margin-bottom: 1rem;" id="btn-back-dashboard">
            Back to Dashboard
        </a>
        <h1>Transcript Audit: {{ $student->name }}</h1>
        <p class="page-subtitle" style="margin-bottom: 0;">Detailed view of academic progress, grade retakes, and statutory credit compliance checks.</p>
    </div>
    
    <div style="text-align: right;">
        <span class="form-label" style="display: block; margin-bottom: 0.25rem;">Graduation Eligibility</span>
        @if($complianceData['graduation_eligible'])
            <span class="badge badge-success" style="font-size: 1rem; padding: 0.5rem 1rem;" id="grad-eligible-badge">APPROVED FOR GRADUATION</span>
        @else
            <span class="badge badge-danger" style="font-size: 1rem; padding: 0.5rem 1rem;" id="grad-ineligible-badge">INELIGIBLE (CREDITS UNDER LIMIT)</span>
        @endif
    </div>
</div>

<div class="grid grid-3">
    <!-- Card 1: Profile Details -->
    <div class="card" style="grid-column: span 1;">
        <div class="card-title flex-between">
            <span>Student Profile</span>
            <span class="card-info-wrap" title="Comprehensive identity, degree program, and enrolment details.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Comprehensive identity, degree program, and enrolment details.</span>
            </span>
        </div>
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <div>
                <span class="form-label">Full Name</span>
                <div style="font-weight: 600; font-size: 1.1rem;">{{ $student->name }}</div>
            </div>
            <div>
                <span class="form-label">Student ID / Email</span>
                <div style="font-weight: 500;"><code>{{ $student->student_id }}</code></div>
                <div style="font-size: 0.9rem; color: var(--text-secondary);">{{ $student->email }}</div>
            </div>
            <div>
                <span class="form-label">Academic Program</span>
                <div style="font-weight: 500;">{{ $student->program_code }}</div>
            </div>
            <div>
                <span class="form-label">Current Intake / Semester</span>
                <div style="font-weight: 500;">Intake {{ $student->intake_semester }} (Semester {{ $student->current_semester ?? '1' }})</div>
            </div>
            <div>
                <span class="form-label">Special Case Flag</span>
                @if($student->specialStatus)
                    <span class="badge badge-warning" id="special-case-label">{{ $student->specialStatus->name }}</span>
                @else
                    <span class="badge badge-secondary" id="standard-case-label">Standard Profile</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Card 2: MQA Statutory Compliance Engine -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-title flex-between" style="margin-bottom: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span>Statutory MQA Credit Compliance Matrix</span>
                <span class="badge badge-info">{{ $complianceData['program_level_label'] ?? 'MQF Level 6 (Bachelor Degree)' }} ({{ $complianceData['required_credits'] ?: 'Not configured' }} Credits Min)</span>
            </div>
            <span class="card-info-wrap" title="Evaluates active credits completed in each MQA classification for {{ $student->program_code }}. Duplicate failure records are excluded from completions.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Evaluates active credits completed in each MQA classification for {{ $student->program_code }}. Duplicate failure records are excluded from completions.</span>
            </span>
        </div>
        
        <div class="grid grid-2" style="margin-bottom: 1.5rem;">
            <div class="stat-card" style="background: rgba(0,0,0,0.15); padding: 1rem; border-radius: 8px; border: 1px solid var(--border);">
                <div class="stat-label">Total Credits Completed</div>
                <div class="stat-value" style="color: {{ $complianceData['total_completed'] >= max(1, $complianceData['required_credits']) ? 'var(--success)' : 'var(--warning)' }}" id="total-credits-completed">
                    {{ $complianceData['total_completed'] }} / {{ $complianceData['required_credits'] ?: 'Not configured' }}
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar {{ $complianceData['total_completed'] >= max(1, $complianceData['required_credits']) ? 'progress-bar-success' : '' }}" style="width: {{ min(($complianceData['total_completed'] / max(1, $complianceData['required_credits'])) * 100, 100) }}%;"></div>
                </div>
            </div>

            <div class="stat-card" style="background: rgba(0,0,0,0.15); padding: 1rem; border-radius: 8px; border: 1px solid var(--border);">
                <div class="stat-label">Current CGPA (Chronological Audit)</div>
                <div class="stat-value" style="color: var(--accent);" id="student-cgpa">
                    {{ $complianceData['cgpa'] }}
                </div>
                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.5rem;">Calculated across all historical module attempts.</div>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            @foreach($complianceData['classifications'] as $id => $classData)
                <div style="background: rgba(255,255,255,0.02); padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid var(--border);">
                    <div class="flex-between">
                        <span style="font-weight: 500;">{{ $classData['name'] }}</span>
                        <span style="font-weight: 600; font-size: 0.9rem;">
                            {{ $classData['completed'] }} / {{ $classData['required'] }} Credits
                            @if($classData['met'])
                                <span class="badge badge-success" style="margin-left: 0.5rem; font-size: 0.65rem;">Met</span>
                            @else
                                <span class="badge badge-danger" style="margin-left: 0.5rem; font-size: 0.65rem;">Not Met</span>
                            @endif
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Section 3: Academic Records Table (Transcript) -->
<div class="card">
    <div class="card-title flex-between">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span>Academic Records Ledger</span>
            <span class="badge badge-info">Chronological Audit Trail</span>
        </div>
        <span class="card-info-wrap" title="Chronological listing of course completions, credit awards, and grades.">
            <span class="material-symbols-outlined card-info-icon">info</span>
            <span class="card-info-popover">Chronological listing of course completions, credit awards, and grades.</span>
        </span>
    </div>
    
    <div class="table-responsive">
        <table id="academic-records-table">
            <thead>
                <tr>
                    <th>Completion Semester</th>
                    <th>Module Code</th>
                    <th>Module Name</th>
                    <th style="text-align: center;">Credits</th>
                    <th>MQA Classification</th>
                    <th style="text-align: center;">Grade</th>
                    <th style="text-align: center;">Grade Points</th>
                    <th>Status / Audit Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td>{{ $rec->completion_semester }}</td>
                        <td><code>{{ $rec->module->module_code ?? 'N/A' }}</code></td>
                        <td style="font-weight: 500;">{{ $rec->module->module_name ?? 'N/A' }}</td>
                        <td style="text-align: center;">{{ $rec->module->credit_hours ?? '-' }}</td>
                        <td>{{ $rec->module->classification->name ?? 'N/A' }}</td>
                        <td style="text-align: center; font-weight: 600; color: {{ $rec->grade === 'F' ? 'var(--danger)' : 'var(--success)' }}">
                            {{ $rec->grade }}
                        </td>
                        <td style="text-align: center;">{{ number_format($rec->grade_points, 2) }}</td>
                        <td>
                            @if($rec->is_latest_passing_attempt)
                                <span class="badge badge-success">Active Override State</span>
                            @elseif($rec->grade === 'F')
                                <span class="badge badge-danger">Failing Attempt</span>
                            @else
                                <span class="badge badge-secondary">Superceded Attempt</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--text-secondary);">No academic records stored for this student. Trigger sync from PLO.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
