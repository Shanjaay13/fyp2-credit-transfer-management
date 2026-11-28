<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Graduation Clearance Dossier - {{ $student->student_id }} - {{ $student->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Calibri', 'Segoe UI', -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            margin: 0;
            padding: 24px;
            font-size: 11.5px;
            line-height: 1.45;
        }
        .container {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px 36px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .no-print {
            margin-bottom: 1.25rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
            justify-content: space-between;
        }
        .btn {
            background: #0f172a;
            color: #ffffff;
            border: 1px solid #0f172a;
            padding: 8px 18px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn:hover {
            background: #1e293b;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-secondary:hover {
            background: #f1f5f9;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .institution-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: -0.5px;
            margin: 0 0 2px 0;
        }
        .institution-sub {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
        }
        .doc-badge {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            text-align: right;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }
        .profile-card {
            background: #fafbfc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
        }
        .profile-card h3 {
            margin: 0 0 8px 0;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 11px;
        }
        .meta-label {
            color: #64748b;
        }
        .meta-val {
            font-weight: 600;
            color: #0f172a;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }
        .table-custom th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: left;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
        }
        .table-custom td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 700;
        }
        .status-met {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .status-pending {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .audit-summary-box {
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            padding: 16px;
            background: #fafbfc;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-top: 36px;
            page-break-inside: avoid;
        }
        .sig-block {
            border-top: 1px solid #0f172a;
            padding-top: 8px;
            text-align: center;
            font-size: 10.5px;
        }
        .sig-title {
            font-weight: 700;
            color: #0f172a;
        }
        .sig-sub {
            color: #64748b;
            font-size: 9.5px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .container {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

@php
    $portalUrl = route('login');
    if (auth()->check()) {
        $u = auth()->user();
        if ($u->role_id == 4) {
            $portalUrl = route('student.dashboard');
        } elseif (in_array($u->role_id, [2, 3])) {
            $portalUrl = isset($student) ? route('pd.student-profile', $student->id) : route('pd.dashboard', ['view' => 'students']);
        } elseif ($u->role_id == 1) {
            $portalUrl = route('admin.dashboard');
        }
    }
@endphp

    <div class="container">
        <!-- Action Buttons (Hidden when printing) -->
        <div class="no-print">
            <div>
                <a href="{{ $portalUrl }}" onclick="handleReturnToPortal(event, '{{ $portalUrl }}')" class="btn btn-secondary" id="btn-return-portal">
                    <span>&larr; Return to Portal</span>
                </a>
            </div>
            <div style="display: flex; gap: 8px;">
                <button onclick="window.print()" class="btn">
                    <span>&#128438; Print / Save as PDF</span>
                </button>
            </div>
        </div>

        <!-- Institutional Header -->
        <div class="header">
            <div>
                <h1 class="institution-title">The Student & Curriculum Management</h1>
                <div class="institution-sub">Institutional Degree Audit &amp; Graduation Clearance Board</div>
                <h2 style="font-size: 14px; font-weight: 800; color: #1e3a8a; margin: 4px 0 0 0;">Degree Audit &amp; Graduation Clearance Dossier</h2>
            </div>
            <div class="doc-badge">
                <div>AUDIT DOSSIER NO: {{ $student->student_id }}-{{ date('Ymd') }}</div>
                <div style="font-weight: 500; font-size: 9.5px; color: #64748b; margin-top: 2px;">Generated on {{ date('d F Y, H:i') }}</div>
            </div>
        </div>

        <!-- Student & Programme Profile -->
        <div class="grid-2">
            <div class="profile-card">
                <h3>Candidate Information</h3>
                <div class="meta-row">
                    <span class="meta-label">Full Name:</span>
                    <span class="meta-val">{{ $student->name }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Student ID:</span>
                    <span class="meta-val">{{ $student->student_id }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Institutional Email:</span>
                    <span class="meta-val">{{ $student->email }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Intake Cohort:</span>
                    <span class="meta-val">{{ $student->intake_semester ?? 'Standard Intake' }}</span>
                </div>
            </div>

            <div class="profile-card">
                <h3>Programme &amp; Degree Track</h3>
                <div class="meta-row">
                    <span class="meta-label">Programme:</span>
                    <span class="meta-val">{{ $student->program_code }} ({{ $programLevel }})</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Study Plan Track:</span>
                    <span class="meta-val">{{ $student->studyPlan ? $student->studyPlan->track . ' (' . $student->studyPlan->year . ')' : 'General Curriculum' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Special Status:</span>
                    <span class="meta-val">{{ $student->specialStatus ? $student->specialStatus->name : ($student->student_type ?? 'Standard Active') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Academic Status:</span>
                    <span class="meta-val" style="color: #047857;">Good Standing</span>
                </div>
            </div>
        </div>

        <!-- Audit Summary Banner -->
        <div class="audit-summary-box">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #64748b; margin-bottom: 2px;">Cumulative GPA (CGPA)</div>
                <div style="font-size: 26px; font-weight: 800; color: #0f172a;">{{ number_format($cgpa, 2) }} <span style="font-size: 12px; font-weight: 600; color: #64748b;">/ 4.00</span></div>
            </div>
            <div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #64748b; margin-bottom: 2px;">Credits Completed / Required</div>
                <div style="font-size: 26px; font-weight: 800; color: #0f172a;">{{ $totalCreditsCompleted }} <span style="font-size: 12px; font-weight: 600; color: #64748b;">/ {{ $targetTotalCredits > 0 ? $targetTotalCredits . ' Credits' : 'Requirement not configured' }}</span></div>
            </div>
            <div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #64748b; margin-bottom: 4px;">Graduation Clearance Decision</div>
                @if($targetTotalCredits > 0 && $totalCreditsCompleted >= $targetTotalCredits && collect($completedCredits)->every(fn($c) => $c['met']))
                    <span class="status-badge status-met" style="font-size: 12px; padding: 6px 14px;">APPROVED FOR GRADUATION</span>
                @else
                    <span class="status-badge status-pending" style="font-size: 12px; padding: 6px 14px;">PENDING FINAL CREDITS ({{ max(0, $targetTotalCredits - $totalCreditsCompleted) }} credits remain)</span>
                @endif
            </div>
        </div>

        <!-- MQA Statutory Classification Audit Table -->
        <div style="margin-bottom: 8px; font-weight: 700; font-size: 13px; color: #0f172a;">
            1. Malaysian Qualifications Agency (MQA) Statutory Classification Audit
        </div>
        <table class="table-custom">
            <thead>
                <tr>
                    <th>MQA Classification Category</th>
                    <th style="text-align: center;">Statutory Min. Required</th>
                    <th style="text-align: center;">Earned / Exempted</th>
                    <th style="text-align: center;">Deficit</th>
                    <th style="text-align: center;">Compliance Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($completedCredits as $comp)
                    <tr>
                        <td style="font-weight: 600;">{{ $comp['name'] }}</td>
                        <td style="text-align: center;">{{ $comp['required'] }} credits</td>
                        <td style="text-align: center; font-weight: 700;">{{ $comp['completed'] }} credits</td>
                        <td style="text-align: center; color: {{ $comp['completed'] >= $comp['required'] ? '#059669' : '#dc2626' }}; font-weight: 600;">
                            {{ max(0, $comp['required'] - $comp['completed']) }} credits
                        </td>
                        <td style="text-align: center;">
                            @if($comp['met'])
                                <span class="status-badge status-met">&check; Requirement Met</span>
                            @else
                                <span class="status-badge status-pending">&bull; In Progress</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Credit Transfer & Exemption (EX) Breakdown -->
        <div style="margin-bottom: 8px; font-weight: 700; font-size: 13px; color: #0f172a;">
            2. Recognized Credit Transfers &amp; Module Exemptions (EX)
        </div>
        @php
            $exRecords = $records->filter(fn($r) => $r->grade === 'EX' || str_contains(strtolower($r->completion_semester ?? ''), 'transfer'));
        @endphp
        @if($exRecords->count() > 0)
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Module Code</th>
                        <th>Module Name</th>
                        <th style="text-align: center;">Credit Hours</th>
                        <th>Source / Prior Institution</th>
                        <th style="text-align: center;">Evaluation Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($exRecords as $ex)
                        <tr>
                            <td style="font-family: monospace; font-weight: 700;">{{ $ex->module->module_code ?? 'EX-MOD' }}</td>
                            <td>{{ $ex->module->module_name ?? 'Exempted Coursework' }}</td>
                            <td style="text-align: center; font-weight: 600;">{{ $ex->module->credit_hours ?? 3 }}</td>
                            <td>{{ $ex->transfer_institution ?? 'Prior Accredited Institution' }}</td>
                            <td style="text-align: center;">
                                <span class="status-badge status-met">Official Exemption (EX)</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div style="padding: 12px; background: #fafbfc; border: 1px solid #e2e8f0; border-radius: 6px; color: #64748b; font-size: 11px; margin-bottom: 20px;">
                No prior external credit transfers or course exemptions recorded for this candidate. Full standard curriculum progression undertaken.
            </div>
        @endif

        <!-- Institutional Sign-Off Block -->
        <div class="signatures">
            <div class="sig-block">
                <div style="height: 38px;"></div>
                <div class="sig-title">{{ $student->name }}</div>
                <div class="sig-sub">Candidate Acknowledgment</div>
            </div>
            <div class="sig-block">
                <div style="height: 38px;"></div>
                <div class="sig-title">Program Director</div>
                <div class="sig-sub">Faculty of Computing &amp; Technology</div>
            </div>
            <div class="sig-block">
                <div style="height: 38px;"></div>
                <div class="sig-title">Academic Registrar</div>
                <div class="sig-sub">Office of Academic &amp; Student Affairs</div>
            </div>
        </div>
    </div>

    <script>
    function handleReturnToPortal(e, fallbackUrl) {
        if (window.opener && !window.opener.closed) {
            e.preventDefault();
            try {
                window.opener.focus();
            } catch (err) {}
            window.close();
            setTimeout(function() {
                window.location.href = fallbackUrl;
            }, 150);
            return;
        }
        if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.host) !== -1) {
            e.preventDefault();
            window.history.back();
            return;
        }
    }
    </script>
</body>
</html>
