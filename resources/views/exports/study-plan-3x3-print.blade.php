<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3x3 Study Plan Matrix - Student & Curriculum Management</title>
    <style>
        @page {
            size: landscape;
            margin: 10mm 15mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            background: #f8fafc;
            color: #000000;
            margin: 0;
            padding: 20px;
            font-size: 11px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .no-print {
            margin-bottom: 1.25rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        .btn {
            background: #f59e0b;
            color: #000000;
            border: 1px solid #d97706;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn:hover {
            background: #d97706;
            color: #ffffff;
        }
        .btn-secondary {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .matrix-table-wrapper {
            margin-bottom: 2.5rem;
            page-break-inside: avoid;
        }
        table.matrix-3x3 {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5px solid #000000;
            font-size: 11px;
        }
        table.matrix-3x3 th,
        table.matrix-3x3 td {
            border: 1px solid #000000;
            padding: 4px 6px;
            line-height: 1.25;
        }
        /* Top Banner */
        .banner-header {
            background: #FFC000 !important;
            color: #000000;
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            padding: 6px !important;
            border: 1.5px solid #000000 !important;
        }
        /* Column Headers */
        .header-gold {
            background: #FFE699 !important;
            color: #000000;
            font-weight: bold;
            text-align: center;
        }
        .header-cyan {
            background: #00CCFF !important;
            color: #000000;
            font-weight: bold;
            text-align: center;
        }
        /* Year Column */
        .year-cell {
            background: #FFFFFF;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            width: 65px;
            font-size: 11.5px;
            border: 1.5px solid #000000 !important;
        }
        /* Module Cells */
        .cell-module {
            background: #FFFFFF;
            color: #000000;
            text-align: left;
            vertical-align: middle;
            white-space: normal;
            word-wrap: break-word;
        }
        .cell-module-mpu {
            background: #D9E1F2 !important;
            color: #000000;
            text-align: left;
            vertical-align: middle;
            white-space: normal;
            word-wrap: break-word;
        }
        .cell-credit {
            background: #FFFFFF;
            text-align: center;
            vertical-align: middle;
            width: 48px;
            font-weight: normal;
        }
        .cell-credit-mpu {
            background: #D9E1F2 !important;
            text-align: center;
            vertical-align: middle;
            width: 48px;
            font-weight: normal;
        }
        /* Semester Subtotal Row */
        .subtotal-spacer {
            background: #FFFFFF;
            border: 1px solid #000000;
        }
        .subtotal-green {
            background: #92D050 !important;
            color: #000000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 11.5px;
        }
        /* Footer Summary */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            font-size: 11.5px;
        }
        .footer-table td {
            padding: 3px 6px;
        }
        .disclaimer-note {
            font-style: italic;
            color: #000000;
            font-size: 11px;
            text-align: left;
        }
        .summary-label {
            font-weight: bold;
            text-align: right;
            padding-right: 12px;
            width: 120px;
        }
        .summary-value {
            font-weight: bold;
            text-align: center;
            border: 1px solid #000000;
            width: 55px;
        }
        .summary-peach {
            background: #F8CBAD !important;
            font-weight: bold;
            text-align: center;
            border: 1px solid #000000;
            width: 55px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .container {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
            .matrix-table-wrapper {
                page-break-inside: avoid;
                margin-bottom: 1.5rem;
            }
        }
    </style>
</head>
<body>

@php
    $portalUrl = route('pd.dashboard', ['view' => 'plans']);
    if (auth()->check()) {
        $u = auth()->user();
        if ($u->role_id == 4) {
            $portalUrl = route('student.dashboard');
        } elseif (in_array($u->role_id, [2, 3])) {
            $portalUrl = isset($student) ? route('pd.student-profile', $student->id) : route('pd.dashboard', ['view' => 'plans']);
        } elseif ($u->role_id == 1) {
            $portalUrl = route('admin.dashboard');
        }
    }
@endphp

<div class="container">
    <div class="no-print">
        <button onclick="window.print()" class="btn">
            Print Matrix / Save as PDF
        </button>
        <a href="{{ $portalUrl }}" onclick="handleReturnToPortal(event, '{{ $portalUrl }}')" class="btn btn-secondary">
            Return to Dashboard
        </a>
    </div>

    @foreach($matrices as $matrix)
        <div class="matrix-table-wrapper">
            <table class="matrix-3x3">
                <thead>
                    <!-- Top Student / Track Banner -->
                    <tr>
                        <th colspan="7" class="banner-header">
                            {{ $matrix['title'] }}
                            @if(!empty($matrix['is_student']) || isset($student))
                                <div style="font-size: 11px; font-weight: 600; margin-top: 3px; color: #78350f; text-transform: uppercase;">
                                    * Proposed Study Plan &mdash; Subject to Change pending Faculty Endorsement *
                                </div>
                                @if(isset($matrix['entity']) && $matrix['entity'] instanceof \App\Models\User)
                                    <div style="font-size: 10.5px; font-weight: 500; margin-top: 2px; color: #1e293b;">
                                        ID: {{ $matrix['entity']->student_id ?? 'N/A' }} | Programme: {{ $matrix['entity']->program_code ?? 'N/A' }} | Intake: {{ $matrix['entity']->intake_semester ?? 'N/A' }}
                                    </div>
                                @endif
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($matrix['years'] as $yNum => $yearData)
                        @php
                            $isYear1 = ($yNum === 1);
                        @endphp

                        <!-- Year Header Row -->
                        <tr>
                            <td rowspan="{{ $yearData['row_count'] + 2 }}" class="year-cell">
                                Year {{ $yNum }}
                            </td>
                            <!-- Sem 1 Header -->
                            <th class="header-gold" style="width: 27%;">{{ $yearData['sem1_label'] }}</th>
                            <th class="header-gold" style="width: 48px;">Credit</th>
                            <!-- Sem 2 Header (Cyan for Year 1 Sem 2, Gold for others) -->
                            <th class="{{ $isYear1 ? 'header-cyan' : 'header-gold' }}" style="width: 27%;">{{ $yearData['sem2_label'] }}</th>
                            <th class="{{ $isYear1 ? 'header-cyan' : 'header-gold' }}" style="width: 48px;">Credit</th>
                            <!-- Sem 3 Header -->
                            <th class="header-gold" style="width: 27%;">{{ $yearData['sem3_label'] }}</th>
                            <th class="header-gold" style="width: 48px;">Credit</th>
                        </tr>

                        <!-- Module Rows -->
                        @foreach($yearData['rows'] as $row)
                            @php
                                $m1 = $row['sem1'];
                                $m2 = $row['sem2'];
                                $m3 = $row['sem3'];

                                $isMpu1 = $m1 && (
                                    str_contains(strtolower($m1->classification->name ?? ''), 'mpu') ||
                                    str_contains(strtolower($m1->classification->name ?? ''), 'general') ||
                                    str_contains(strtolower($m1->classification->name ?? ''), 'elective') ||
                                    str_contains(strtolower($m1->module_code), 'mpu') ||
                                    str_contains(strtolower($m1->module_name), 'malaysian') ||
                                    str_contains(strtolower($m1->module_name), 'thinking') ||
                                    str_contains(strtolower($m1->module_name), 'etika') ||
                                    str_contains(strtolower($m1->module_name), 'falsafah') ||
                                    str_contains(strtolower($m1->module_name), 'community')
                                );

                                $isMpu2 = $m2 && (
                                    str_contains(strtolower($m2->classification->name ?? ''), 'mpu') ||
                                    str_contains(strtolower($m2->classification->name ?? ''), 'general') ||
                                    str_contains(strtolower($m2->classification->name ?? ''), 'elective') ||
                                    str_contains(strtolower($m2->module_code), 'mpu') ||
                                    str_contains(strtolower($m2->module_name), 'malaysian') ||
                                    str_contains(strtolower($m2->module_name), 'thinking') ||
                                    str_contains(strtolower($m2->module_name), 'etika') ||
                                    str_contains(strtolower($m2->module_name), 'falsafah') ||
                                    str_contains(strtolower($m2->module_name), 'community')
                                );

                                $isMpu3 = $m3 && (
                                    str_contains(strtolower($m3->classification->name ?? ''), 'mpu') ||
                                    str_contains(strtolower($m3->classification->name ?? ''), 'general') ||
                                    str_contains(strtolower($m3->classification->name ?? ''), 'elective') ||
                                    str_contains(strtolower($m3->module_code), 'mpu') ||
                                    str_contains(strtolower($m3->module_name), 'malaysian') ||
                                    str_contains(strtolower($m3->module_name), 'thinking') ||
                                    str_contains(strtolower($m3->module_name), 'etika') ||
                                    str_contains(strtolower($m3->module_name), 'falsafah') ||
                                    str_contains(strtolower($m3->module_name), 'community')
                                );
                            @endphp
                            <tr>
                                <!-- Sem 1 Module & Credit -->
                                <td class="{{ $isMpu1 ? 'cell-module-mpu' : 'cell-module' }}"
                                    @if($m1 && isset($m1->prereq_met) && !$m1->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important;" @endif>
                                    {{ $m1 ? $m1->module_name : '' }}
                                    @if($m1 && isset($m1->prereq_met) && !$m1->prereq_met)
                                        <span style="color: #dc2626; font-weight: bold; font-size: 9.5px; display: block;">[Pre Unmet: {{ $m1->prereq_name }}]</span>
                                    @endif
                                </td>
                                <td class="{{ $isMpu1 ? 'cell-credit-mpu' : 'cell-credit' }}"
                                    @if($m1 && isset($m1->prereq_met) && !$m1->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important; color: #b91c1c; font-weight: bold;" @endif>
                                    {{ $m1 ? $m1->credit_hours : '' }}
                                </td>

                                <!-- Sem 2 Module & Credit -->
                                <td class="{{ $isMpu2 ? 'cell-module-mpu' : 'cell-module' }}"
                                    @if($m2 && isset($m2->prereq_met) && !$m2->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important;" @endif>
                                    {{ $m2 ? $m2->module_name : '' }}
                                    @if($m2 && isset($m2->prereq_met) && !$m2->prereq_met)
                                        <span style="color: #dc2626; font-weight: bold; font-size: 9.5px; display: block;">[Pre Unmet: {{ $m2->prereq_name }}]</span>
                                    @endif
                                </td>
                                <td class="{{ $isMpu2 ? 'cell-credit-mpu' : 'cell-credit' }}"
                                    @if($m2 && isset($m2->prereq_met) && !$m2->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important; color: #b91c1c; font-weight: bold;" @endif>
                                    {{ $m2 ? $m2->credit_hours : '' }}
                                </td>

                                <!-- Sem 3 Module & Credit -->
                                <td class="{{ $isMpu3 ? 'cell-module-mpu' : 'cell-module' }}"
                                    @if($m3 && isset($m3->prereq_met) && !$m3->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important;" @endif>
                                    {{ $m3 ? $m3->module_name : '' }}
                                    @if($m3 && isset($m3->prereq_met) && !$m3->prereq_met)
                                        <span style="color: #dc2626; font-weight: bold; font-size: 9.5px; display: block;">[Pre Unmet: {{ $m3->prereq_name }}]</span>
                                    @endif
                                </td>
                                <td class="{{ $isMpu3 ? 'cell-credit-mpu' : 'cell-credit' }}"
                                    @if($m3 && isset($m3->prereq_met) && !$m3->prereq_met) style="border: 2px solid #ef4444 !important; background-color: #fef2f2 !important; color: #b91c1c; font-weight: bold;" @endif>
                                    {{ $m3 ? $m3->credit_hours : '' }}
                                </td>
                            </tr>
                        @endforeach

                        <!-- Semester Subtotal Row with Green Boxes -->
                        <tr>
                            <td class="subtotal-spacer"></td>
                            <td class="subtotal-green">{{ $yearData['sem1_credits'] }}</td>
                            <td class="subtotal-spacer"></td>
                            <td class="subtotal-green">{{ $yearData['sem2_credits'] }}</td>
                            <td class="subtotal-spacer"></td>
                            <td class="subtotal-green">{{ $yearData['sem3_credits'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Bottom Summary Section -->
            <table class="footer-table">
                <tr>
                    <td class="disclaimer-note" rowspan="3" style="vertical-align: top; padding-top: 6px;">
                        *This table is subject to change.
                    </td>
                    <td style="width: auto;"></td>
                    <td class="summary-label">TOTAL</td>
                    <td class="summary-peach">{{ $matrix['total_enrolled_credits'] }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="summary-label">Exemptions</td>
                    <td class="summary-value">{{ $matrix['exemptions_count'] }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="summary-label" style="font-weight: 800;">Degree Target</td>
                    <td class="summary-value" style="font-weight: 800; background: #f8fafc;">{{ $matrix['grand_total'] }}</td>
                </tr>
            </table>
        </div>
    @endforeach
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
