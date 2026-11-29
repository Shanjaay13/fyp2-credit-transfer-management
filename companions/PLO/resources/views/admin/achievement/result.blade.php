@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Achievement Analysis Results</h1>

                @if (isset($filterInfo) && !empty($filterInfo))
                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="text-sm text-gray-600">Filtered by:</span>
                        @if (isset($filterInfo['semester']))
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                                Semester: {{ $filterInfo['semester'] }}
                            </span>
                        @endif
                        @if (isset($filterInfo['programme']))
                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium">
                                Programme: {{ $filterInfo['programme'] }}
                            </span>
                        @endif
                        @if (isset($filterInfo['module']))
                            <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-medium">
                                Module: {{ $filterInfo['module'] }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            @if (isset($message))
                <!-- No Data Message -->
                <div class="text-center py-12">
                    <div class="mb-4">
                        <i class="fas fa-chart-bar text-gray-400 text-4xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-2">{{ $message }}</h3>
                    <p class="text-gray-500 mb-6">Try adjusting your filter criteria or ensure data exists for the selected
                        options.</p>
                    <a href="{{ route('achievement.index') }}"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Filters
                    </a>
                </div>
            @else
                <!-- Module Performance Table -->
                <div id="print-area">
                    <div class="mt-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Module Performance (Admin Overview)</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border border-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Semester
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Module
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lecturer
                                        </th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            Students</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Fail %
                                        </th>
                                        @for ($i = 1; $i <= 11; $i++)
                                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                                PLO {{ $i }}
                                            </th>
                                        @endfor
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($modulePerformance as $index => $mp)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-4 text-sm text-gray-700">{{ $mp['semester'] ?? 'N/A' }}</td>
                                            <td class="px-4 py-4 text-sm font-medium text-gray-900">{{ $mp['module'] }}</td>
                                            <td class="px-4 py-4 text-sm text-gray-900">{{ $mp['code'] }}</td>
                                            <td class="px-4 py-4 text-sm text-center">{{ $mp['lecturer'] }}</td>
                                            <td class="px-4 py-4 text-sm text-center">{{ $mp['total_students'] }}</td>
                                            <td class="px-4 py-4 text-sm text-center">
                                                <span
                                                    class="{{ $mp['fail_percent'] >= 50 ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }} px-2 py-1 rounded-full text-xs">
                                                    {{ $mp['fail_percent'] }}%
                                                </span>
                                            </td>
                                            @for ($i = 1; $i <= 11; $i++)
                                                @php
                                                    $plo = collect($modulePlos[$mp['code']] ?? [])->firstWhere(
                                                        'name',
                                                        'PLO' . $i,
                                                    );
                                                @endphp
                                                <td class="px-4 py-4 text-sm text-center">
                                                    @if ($plo)
                                                        <span class="font-medium {{ $plo['status']['class'] }}">
                                                            {{ $plo['average'] }}%
                                                        </span>
                                                    @else
                                                        <span class="text-gray-400">N/A</span>
                                                    @endif
                                                </td>
                                            @endfor
                                            <td class="px-4 py-4 text-sm text-center">
                                                <button onclick="toggleDetails('details-{{ $index }}', this)"
                                                    class="text-blue-600 hover:text-blue-800 flex items-center justify-center">
                                                    <span>Details</span>
                                                    <i class="fas fa-chevron-down ml-1 text-xs"></i>
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Hidden details row -->
                                        <tr id="details-{{ $index }}" class="hidden bg-gray-50">
                                            <td colspan="8" class="px-4 py-4">
                                                <div class="space-y-8">
                                                    <!-- PLO Achievement
                                                            <div>
                                                                <h4 class="font-medium text-gray-800 mb-3 flex items-center">
                                                                    <i class="fas fa-university text-green-500 mr-2"></i>
                                                                    PLO Achievement
                                                                </h4>
                                                                <div class="w-full">
                                                                    <table
                                                                        class="w-full table-fixed border border-gray-200 text-xs">
                                                                        <thead class="bg-green-50">
                                                                            <tr>
                                                                                @for ($i = 1; $i <= 11; $i++)
    <th
                                                                                        class="px-1 py-2 text-center font-medium text-gray-600 uppercase">
                                                                                        PLO{{ $i }}
                                                                                    </th>
    @endfor
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            <tr>
                                                                                @for ($i = 1; $i <= 11; $i++)
    @php
        // find the PLO with name = "PLO$i"
        $plo = collect($modulePlos[$mp['code']] ?? [])->firstWhere('name', 'PLO' . $i);
    @endphp
                                                                                    <td class="px-1 py-2 text-center">
                                                                                        @if ($plo)
    <div class="flex flex-col items-center">
                                                                                                <span
                                                                                                    class="text-gray-700 font-medium text-xs">{{ $plo['average'] }}%</span>
                                                                                                <span
                                                                                                    class="{{ $plo['status']['class'] }} px-1 py-0.5 rounded-full text-[10px] mt-1">
                                                                                                    {{ $plo['status']['level'] }}
                                                                                                </span>
                                                                                            </div>
@else
    <div class="flex flex-col items-center">
                                                                                                <span
                                                                                                    class="text-gray-400 font-medium text-xs">N/A</span>
                                                                                                <span
                                                                                                    class="bg-gray-200 text-gray-500 px-1 py-0.5 rounded-full text-[10px] mt-1">
                                                                                                    -
                                                                                                </span>
                                                                                            </div>
    @endif
                                                                                    </td>
    @endfor
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>-->


                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                                        <!-- CLO Achievement -->
                                                        <div>
                                                            <h4 class="font-medium text-gray-800 mb-3 flex items-center">
                                                                <i class="fas fa-graduation-cap text-blue-500 mr-2"></i>
                                                                CLO Achievement
                                                            </h4>
                                                            @if (isset($moduleClos[$mp['code']]) && count($moduleClos[$mp['code']]) > 0)
                                                                <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                                                                    @foreach ($moduleClos[$mp['code']] as $clo)
                                                                        <div
                                                                            class="border-l-4 border-blue-500 pl-3 py-2 bg-white rounded">
                                                                            <div class="flex justify-between items-center">
                                                                                <span class="font-medium">CLO
                                                                                    {{ $clo['name'] }}</span>
                                                                                <span
                                                                                    class="text-xs {{ $clo['status']['class'] }} px-2 py-1 rounded">
                                                                                    {{ $clo['average'] }}%
                                                                                    ({{ $clo['status']['level'] }})
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @else
                                                                <p class="text-sm text-gray-500">No CLO data available</p>
                                                            @endif
                                                        </div>
                                                        <!-- Assessment Pass Rates -->
                                                        <div>
                                                            <h4 class="font-medium text-gray-800 mb-3 flex items-center">
                                                                <i class="fas fa-clipboard-check text-purple-500 mr-2"></i>
                                                                Assessment Pass Rates
                                                            </h4>
                                                            @if (isset($moduleAssessments[$mp['code']]) && count($moduleAssessments[$mp['code']]) > 0)
                                                                <div class="space-y-2">
                                                                    @foreach ($moduleAssessments[$mp['code']] as $assessment)
                                                                        <div
                                                                            class="flex justify-between items-center border-b pb-2 text-sm">
                                                                            <span>{{ $assessment['name'] }}</span>
                                                                            <span
                                                                                class="{{ $assessment['pass_rate'] >= 70 ? 'text-green-600' : ($assessment['pass_rate'] >= 50 ? 'text-yellow-600' : 'text-red-600') }}">
                                                                                {{ $assessment['pass_rate'] }}%
                                                                                ({{ $assessment['passed_students'] }}/{{ $assessment['total_students'] }})
                                                                            </span>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @else
                                                                <p class="text-sm text-gray-500">No assessment data
                                                                    available</p>
                                                            @endif
                                                        </div>

                                                    </div>

                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-100 font-bold">
                                <tr id="ploTotalsRow">
                                    <td colspan="5" class="px-4 py-3 text-right">Average</td>
                                    <td></td> <!-- Fail % average can go here if you want -->
                                    <!-- PLO averages will be filled by JS -->
                                </tr>
                            </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Summary Statistics -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Summary Statistics</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-blue-800">
                                    {{ round(collect($modulePerformance)->avg('fail_percent'), 1) }}%
                                </div>
                                <div class="text-sm text-blue-600">Average Failure Rate</div>
                            </div>

                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-green-800">
                                    {{ collect($modulePerformance)->max('total_students') }}
                                </div>
                                <div class="text-sm text-green-600">Total Students</div>
                            </div>

                            <div class="bg-purple-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-purple-800">
                                    {{ collect($modulePerformance)->where('fail_percent', '>', 50)->count() }}
                                </div>
                                <div class="text-sm text-purple-600">Modules Below 50% Failure</div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4 mt-8 pt-6 border-t border-gray-200">
                        <a href="{{ route('achievement.index') }}"
                            class="px-6 py-2 bg-gray-500 text-white font-medium rounded-md shadow-sm hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Back to Filters
                        </a>

                        <button onclick="window.print()"
                            class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                            <i class="fas fa-print mr-2"></i>
                            Print Report
                        </button>
                    </div>
            @endif
        </div>
    </div>

    <script>
        function toggleDetails(id, button) {
            const element = document.getElementById(id);
            element.classList.toggle('hidden');

            // Toggle icon
            const icon = button.querySelector('i');
            icon.classList.toggle('fa-chevron-down');
            icon.classList.toggle('fa-chevron-up');

            // Update button text
            const span = button.querySelector('span');
            span.textContent = element.classList.contains('hidden') ? 'Details' : 'Hide';
        }

        function calculatePloAverages() {
            const table = document.querySelector("table");
            const rows = table.querySelectorAll("tbody tr:not([id^='details-'])"); // exclude detail rows
            const totalsRow = document.getElementById("ploTotalsRow");

            let ploCount = 11; // PLO1 ... PLO11
            let sums = Array(ploCount).fill(0);
            let counts = Array(ploCount).fill(0);

            rows.forEach(row => {
                const cells = row.querySelectorAll("td");

                // PLO columns start after Students & Fail% → index offset = 6
                for (let i = 0; i < ploCount; i++) {
                    const cell = cells[6 + i]; 
                    if (cell) {
                        let text = cell.innerText.replace("%", "").trim();
                        let val = parseFloat(text);
                        if (!isNaN(val)) {
                            sums[i] += val;
                            counts[i] += 1;
                        }
                    }
                }
            });

            // Fill totals row
            let html = `<td colspan="5" class="px-4 py-3 text-right">Average</td><td></td>`;
            for (let i = 0; i < ploCount; i++) {
                let avg = counts[i] > 0 ? (sums[i] / counts[i]).toFixed(2) : "N/A";
                html += `<td class="px-4 py-3 text-center">${avg}%</td>`;
            }
            html += `<td></td>`; // for Actions col

            totalsRow.innerHTML = html;
        }

        document.addEventListener("DOMContentLoaded", calculatePloAverages);
    </script>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            #print-area,
            #print-area * {
                visibility: visible;
            }

            #print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .print-table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 11px !important;
            }

            .print-table th,
            .print-table td {
                word-wrap: break-word !important;
                white-space: normal !important;
                padding: 3px !important;
            }

            .hidden {
                display: table-row !important;
                visibility: visible !important;
            }

            .overflow-x-auto,
            .overflow-y-auto,
            .max-h-60 {
                overflow: visible !important;
                max-height: none !important;
            }

            .no-print,
            button {
                display: none !important;
            }
        }
    </style>
@endsection
