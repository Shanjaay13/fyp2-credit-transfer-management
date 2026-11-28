<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Completeness Master List - Student & Curriculum Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #ffffff;
            color: #0f172a;
            margin: 0;
            padding: 2rem;
            font-size: 12px;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #ea580c;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .subtitle {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }
        .meta-info {
            text-align: right;
            font-size: 11px;
            color: #64748b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-align: left;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            font-size: 11.5px;
        }
        tr:nth-child(even) {
            background: #fdfdfe;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 700;
        }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .no-print {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 0.5rem;
        }
        .btn {
            background: #ea580c;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            th { background: #f1f5f9 !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

@php
    $portalUrl = route('pd.dashboard', ['view' => 'students']);
    if (auth()->check()) {
        $u = auth()->user();
        if ($u->role_id == 4) {
            $portalUrl = route('student.dashboard');
        } elseif (in_array($u->role_id, [2, 3])) {
            $portalUrl = route('pd.dashboard', ['view' => 'students']);
        } elseif ($u->role_id == 1) {
            $portalUrl = route('admin.dashboard');
        }
    }
@endphp

    <div class="no-print">
        <button onclick="window.print()" class="btn">Print Document / Save PDF</button>
        <a href="{{ $portalUrl }}" onclick="handleReturnToPortal(event, '{{ $portalUrl }}')" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <div class="header-bar">
        <div>
            <h1 class="title">Student Academic Completeness Master List</h1>
            <p class="subtitle">Academic Management Portal • Degree Graduation & Credit Audit Report</p>
        </div>
        <div class="meta-info">
            <div><strong>Report Date:</strong> {{ date('d M Y, H:i') }}</div>
            <div><strong>Total Students:</strong> {{ count($studentsWithMetrics) }}</div>
            <div><strong>Credit requirement:</strong> By programme</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Student Name</th>
                <th>Programme</th>
                <th>Cohort / Track</th>
                <th>Category</th>
                <th style="text-align: center;">Credits Completed</th>
                <th>Statutory Status</th>
                <th>Assigned reviewer</th>
            </tr>
        </thead>
        <tbody>
            @forelse($studentsWithMetrics as $item)
                @php $st = $item['model']; $credits = $item['completed_credits']; $target = $item['target_credits']; @endphp
                <tr>
                    <td style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #ea580c;">
                        {{ $st->student_id }}
                    </td>
                    <td style="font-weight: 600;">
                        {{ $st->name }}
                        <div style="font-size: 10px; color: #64748b;">{{ $st->email }}</div>
                    </td>
                    <td><strong>{{ $st->program_code }}</strong></td>
                    <td>{{ $st->intake_semester }} ({{ $st->intake_type ?? 'Intake A' }})</td>
                    <td>
                        <span class="badge {{ $st->student_type === 'Credit Transfer' ? 'badge-info' : 'badge-warning' }}">
                            {{ $st->student_type ?? 'Normal' }}
                        </span>
                    </td>
                    <td style="text-align: center; font-weight: 700; font-size: 12px;">
                        {{ $credits }} / {{ $target }} cr
                    </td>
                    <td>
                        @if($target <= 0)
                            <span class="badge badge-warning">Programme requirement not configured</span>
                        @elseif($credits >= $target)
                            <span class="badge badge-success">Credit total met; review classifications</span>
                        @else
                            <span class="badge badge-warning">{{ $target - $credits }} cr remaining</span>
                        @endif
                    </td>
                    <td>{{ $st->assignedPic ? $st->assignedPic->name : 'Unassigned' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2rem; color: #64748b;">
                        No student completeness records found matching the criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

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
