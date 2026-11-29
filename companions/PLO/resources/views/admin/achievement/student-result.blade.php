@extends('admin.layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Student Achievement Results</h1>
                <p class="text-gray-600">Detailed CLO & PLO achievement report for the selected student.</p>

                <div class="mt-4 flex flex-wrap gap-2 mb-4">
                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                        {{ $student->student_name }}
                    </span>
                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-medium">
                        Student ID: {{ $student->student_id ?? 'N/A' }}
                    </span>
                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium">
                        {{ $student->programme ?? 'No Programme' }}
                    </span>
                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-medium">
                        {{ $student->semester->name ?? 'No Semester' }}
                    </span>
                </div>
            </div>

            @if (isset($message))
                <!-- No Data -->
                <div class="text-center py-12">
                    <div class="mb-4">
                        <i class="fas fa-exclamation-triangle text-gray-400 text-4xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-2">{{ $message }}</h3>
                    <a href="{{ route('achievement.student.index') }}"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Student Filter
                    </a>
                </div>
            @else
                <!-- Module Performance -->
                <div id="print-area">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Module Performance</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border border-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Module Code
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Module Name
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Semester
                                    </th>

                                    <!-- Fixed PLO columns -->
                                    @for ($i = 1; $i <= 11; $i++)
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">PLO
                                            {{ $i }}</th>
                                    @endfor

                                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($modules as $index => $mp)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-4 text-sm font-medium text-gray-900">{{ $mp['code'] }}</td>
                                        <td class="px-4 py-4 text-sm text-gray-700">{{ $mp['name'] }}</td>
                                        <td class="px-4 py-4 text-sm text-gray-700">{{ $mp['semester'] }}</td>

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
                                        <td colspan="15" class="px-4 py-4">
                                            <div class="space-y-8">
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
                                                            <p class="text-sm text-gray-500">No assessment data available
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>


                <!-- Overall PLO Summary -->
                <div class="mt-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Overall PLO Summary</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border border-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    @for ($i = 1; $i <= 11; $i++)
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            PLO {{ $i }}
                                        </th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr>
                                    @for ($i = 1; $i <= 11; $i++)
                                        @php
                                            $plo = $ploSummary['PLO' . $i] ?? null;
                                        @endphp
                                        <td class="px-4 py-4 text-sm text-center">
                                            @if ($plo && $plo['average'] !== null)
                                                <span class="font-medium {{ $plo['status']['class'] }}">
                                                    {{ $plo['average'] }}%
                                                </span>
                                            @else
                                                <span class="text-gray-400">N/A</span>
                                            @endif
                                        </td>
                                    @endfor
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-col sm:flex-row gap-4 mt-8 pt-6 border-t border-gray-200">
                    <a href="{{ route('achievement.student.index') }}"
                        class="px-6 py-2 bg-gray-500 text-white font-medium rounded-md shadow-sm hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Filter
                    </a>
                    <button onclick="window.print()"
                        class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md shadow-sm hover:bg-blue-700 transition">
                        <i class="fas fa-print mr-2"></i> Print Report
                    </button>
                </div>
            @endif
        </div>
    </div>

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

    <script>
        function toggleDetails(id, button) {
            const element = document.getElementById(id);
            element.classList.toggle('hidden');
            const icon = button.querySelector('i');
            icon.classList.toggle('fa-chevron-down');
            icon.classList.toggle('fa-chevron-up');
            const span = button.querySelector('span');
            span.textContent = element.classList.contains('hidden') ? 'Details' : 'Hide';
        }
    </script>
@endsection
