@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div class="flex items-center">
                    <a href="{{ route('modules.index') }}" class="text-orange-500 hover:text-orange-600 mr-3 text-2xl">
                        <i class="fas fa-arrow-circle-left"></i>
                    </a>
                    <div>
                        <h2 class="text-2xl font-bold text-orange-500">[{{ $module->semester->name }}] {{ $module->module_code }} {{ $module->module_name }} - Results</h2>
                        <!--p class="text-gray-600">{{ $module->module_code }}</p-->
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('marks.edit', $module->id) }}"
                        class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-edit mr-2"></i>Edit Marks
                    </a>
                    <a href="{{ route('analysis.show', $module->id) }}"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-chart-bar mr-2"></i> View Analysis
                    </a>
                    <button onclick="exportToExcel()"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-file-excel mr-2"></i>Export to Excel
                    </button>
                </div>
            </div>
        </div>

        <!-- Results Section -->
        <div class="bg-white rounded-lg shadow-md p-6">
            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    {{ session('error') }}
                </div>
            @endif

            @if ($students->isEmpty())
                <div class="text-center p-12">
                    <i class="fas fa-clipboard-list text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600">No Results Found</h3>
                    <p class="text-gray-500 mb-4">No student results have been added for this module yet.</p>
                    <a href="{{ route('marks.edit', $module->id) }}"
                        class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition duration-200 inline-block">
                        <i class="fas fa-plus mr-2"></i>Add Marks
                    </a>
                </div>
            @else
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-gray-700">
                        Total Students: <span class="text-orange-500">{{ $students->count() }}</span>
                    </h3>
                </div>

                @php
                    $finalExam = $assessments->where('is_final', 1)->first();
                    $courseworkAssessments = $assessments->where('is_final', 0);
                    $courseworkWeightage = $courseworkAssessments->sum('weightage');
                @endphp

                <div class="overflow-x-auto">
                    <table id="resultsTable" class="min-w-full bg-white border border-gray-200">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th rowspan="2" class="py-3 px-4 text-left border-r border-gray-700">#</th>
                                <th rowspan="2" class="py-3 px-4 text-left border-r border-gray-700">Student Name</th>
                                <th rowspan="2" class="py-3 px-4 text-left border-r border-gray-700">Student ID</th>

                                @if ($finalExam)
                                    <!-- Individual Assessments (Non-Final) -->
                                    @foreach ($courseworkAssessments as $assessment)
                                        <th colspan="2"
                                            class="py-3 px-4 text-center bg-blue-100 text-gray-800 border-r border-gray-700">
                                            {{ $assessment->assessment_name }}
                                            <div class="text-xs mt-1">
                                                <span
                                                    class="bg-blue-500 text-white px-2 py-1 rounded">({{ $assessment->weightage }}%)</span>
                                            </div>
                                        </th>
                                    @endforeach

                                    <!-- Total Coursework -->
                                    <th colspan="2"
                                        class="py-3 px-4 text-center bg-green-100 text-gray-800 border-r border-gray-700">
                                        Total Coursework ({{ $courseworkWeightage }}%)
                                        <div class="text-xs mt-1">
                                            <span class="bg-green-500 text-white px-2 py-1 rounded">Marks after multiplying
                                                weighting</span>
                                        </div>
                                    </th>

                                    <!-- Final Exam -->
                                    <th colspan="3"
                                        class="py-3 px-4 text-center bg-orange-100 text-gray-800 border-r border-gray-700">
                                        {{ $finalExam->assessment_name }}
                                        <div class="text-xs mt-1">
                                            <span
                                                class="bg-orange-500 text-white px-2 py-1 rounded">({{ $finalExam->weightage }}%)</span>
                                        </div>
                                    </th>

                                    <!-- Final Grade and Result -->
                                    <th rowspan="2" class="py-3 px-4 text-center border-r border-gray-700">Total Marks
                                    </th>
                                    <th rowspan="2" class="py-3 px-4 text-center border-r border-gray-700">Moderated
                                        Marks</th>
                                    <th rowspan="2" class="py-3 px-4 text-center border-r border-gray-700">Final Grade
                                    </th>
                                    <th rowspan="2" class="py-3 px-4 text-center">Result</th>
                                @else
                                    <!-- Original structure for no final exam -->
                                    @foreach ($assessments as $assessment)
                                        <th colspan="2"
                                            class="py-3 px-4 text-center bg-orange-100 text-gray-800 border-r border-gray-700">
                                            {{ $assessment->assessment_name }}
                                            <div class="text-xs mt-1">
                                                <span
                                                    class="bg-orange-500 text-white px-2 py-1 rounded">{{ $assessment->weightage }}%</span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th rowspan="2" class="py-3 px-4 text-center border-r border-gray-700">Total</th>
                                @endif

                                @if (!$finalExam)
                                    <th rowspan="2" class="py-3 px-4 text-center">Actions</th>
                                @endif
                            </tr>
                            <tr>
                                @if ($finalExam)
                                    @foreach ($courseworkAssessments as $assessment)
                                        <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Raw Mark</th>
                                        <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Marks after
                                            multiplying weighting</th>
                                    @endforeach
                                    <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Assessment (CA)
                                    </th>
                                    <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Coursework Grade
                                    </th>
                                    <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Raw Mark</th>
                                    <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Marks after
                                        multiplying weighting</th>
                                    <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Final Exam Grade
                                    </th>
                                @else
                                    @foreach ($assessments as $assessment)
                                        <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Marks</th>
                                        <th class="py-2 px-4 bg-gray-700 text-center border-r border-gray-600">Weighted</th>
                                    @endforeach
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $index => $student)
                                <tr class="border-b border-gray-200 hover:bg-gray-50"
                                    data-student-id="{{ $student->id }}">
                                    <td class="py-3 px-4 border-r border-gray-200">{{ $index + 1 }}</td>
                                    <td class="py-3 px-4 border-r border-gray-200">{{ $student->student_name }}</td>
                                    <td class="py-3 px-4 border-r border-gray-200 font-medium">{{ $student->student_id }}
                                    </td>

                                    @php
                                        $total_weighted = 0;
                                        $coursework_total = 0;
                                        $final_marks = 0;
                                        $final_weighted = 0;
                                    @endphp

                                    @if ($finalExam)
                                        <!-- Coursework Assessments -->
                                        @foreach ($courseworkAssessments as $assessment)
                                            @php
                                                $result = $student->results->firstWhere(
                                                    'assessment_id',
                                                    $assessment->id,
                                                );
                                                $o_marks = $result ? $result->o_marks : 0;
                                                $w_marks = $result ? $result->w_marks : 0;
                                                $coursework_total += $w_marks;
                                            @endphp
                                            <td class="py-3 px-4 text-center border-r border-gray-200">
                                                {{ number_format($o_marks, 1) }}</td>
                                            <td class="py-3 px-4 text-center border-r border-gray-200 bg-blue-50">
                                                {{ number_format($w_marks, 1) }}</td>
                                        @endforeach

                                        <!-- Total Coursework -->
                                        @php
                                            $coursework_grade = '';
                                            if ($coursework_total >= $courseworkWeightage / 2) {
                                                $coursework_grade = 'Pass';
                                            } else {
                                                $coursework_grade = 'Fail';
                                            }
                                        @endphp
                                        <td
                                            class="py-3 px-4 text-center border-r border-gray-200 bg-green-50 font-semibold">
                                            {{ number_format($coursework_total, 1) }}</td>
                                        <td
                                            class="py-3 px-4 text-center border-r border-gray-200  @if ($coursework_grade == 'Fail') bg-red-100 text-red-700 @else bg-green-100 text-green-700 @endif font-semibold">
                                            {{ $coursework_grade }}</td>

                                        <!-- Final Exam -->
                                        @php
                                            $final_result = $student->results->firstWhere(
                                                'assessment_id',
                                                $finalExam->id,
                                            );
                                            $final_marks = $final_result ? $final_result->o_marks : 0;
                                            $final_weighted = $final_result ? $final_result->w_marks : 0;
                                            $total_weighted = $coursework_total + $final_weighted;

                                            // Calculate final exam grade based only on final exam marks
                                            $final_exam_grade = '';
                                            if ($final_marks >= 50) {
                                                $final_exam_grade = 'Pass';
                                            } else {
                                                $final_exam_grade = 'Fail';
                                            }
                                        @endphp
                                        <td class="py-3 px-4 text-center border-r border-gray-200">
                                            {{ number_format($final_marks, 1) }}</td>
                                        <td class="py-3 px-4 text-center border-r border-gray-200 bg-orange-50">
                                            {{ number_format($final_weighted, 1) }}</td>
                                        <td
                                            class="py-3 px-4 text-center border-r border-gray-200 bg-orange-50 font-semibold
                                            @if ($final_exam_grade == 'Fail') bg-red-100 text-red-700 @else bg-green-100 text-green-700 @endif">
                                            {{ $final_exam_grade }}
                                        </td>

                                        <!-- Final Grade and Result -->
                                        @php
                                            $final_grade = '';
                                            $result_status = '';
                                            if ($total_weighted >= 90) {
                                                $final_grade = 'A+';
                                            } elseif ($total_weighted >= 80) {
                                                $final_grade = 'A';
                                            } elseif ($total_weighted >= 75) {
                                                $final_grade = 'A-';
                                            } elseif ($total_weighted >= 70) {
                                                $final_grade = 'B+';
                                            } elseif ($total_weighted >= 65) {
                                                $final_grade = 'B';
                                            } elseif ($total_weighted >= 60) {
                                                $final_grade = 'B-';
                                            } elseif ($total_weighted >= 55) {
                                                $final_grade = 'C+';
                                            } elseif ($total_weighted >= 50) {
                                                $final_grade = 'C';
                                            } else {
                                                $final_grade = 'F';
                                            }

                                            if ($total_weighted >= 50) {
                                                if (
                                                    $final_marks >= 50 &&
                                                    $coursework_total >= $courseworkWeightage / 2
                                                ) {
                                                    $result_status = 'PASS';
                                                } elseif ($final_marks >= 50) {
                                                    $result_status = 'FAIL RESUBMIT CA';
                                                    $final_grade = 'F';
                                                } elseif ($coursework_total >= $courseworkWeightage / 2) {
                                                    $result_status = 'FAIL RESIT FA';
                                                    $final_grade = 'F';
                                                } else {
                                                    $result_status = 'FAIL REPEAT';
                                                    $final_grade = 'F';
                                                }
                                            } else {
                                                $result_status = 'FAIL REPEAT';
                                            }
                                        @endphp
                                        <td class="py-3 px-4 font-semibold text-center border-r border-gray-200">
                                            {{ number_format($total_weighted, 1) }}</td>
                                        <td class="py-3 px-4 font-semibold text-center border-r border-gray-200">
                                            {{ number_format($total_weighted, 1) }}</td>
                                        <td
                                            class="py-3 px-4 font-semibold text-center border-r border-gray-200 
                                            @if ($final_grade == 'F') bg-red-100 text-red-700 @else bg-green-100 text-green-700 @endif">
                                            {{ $final_grade }}
                                        </td>
                                        <td
                                            class="py-3 px-4 font-semibold text-center
                                            @if ($result_status == 'PASS') bg-green-100 text-green-700 @else bg-red-100 text-red-700 @endif">
                                            {{ $result_status }}
                                        </td>
                                    @else
                                        <!-- Original structure -->
                                        @foreach ($assessments as $assessment)
                                            @php
                                                $result = $student->results->firstWhere(
                                                    'assessment_id',
                                                    $assessment->id,
                                                );
                                                $o_marks = $result ? $result->o_marks : 0;
                                                $w_marks = $result ? $result->w_marks : 0;
                                                $total_weighted += $w_marks;
                                            @endphp
                                            <td class="py-3 px-4 text-center border-r border-gray-200">
                                                {{ number_format($o_marks, 1) }}</td>
                                            <td class="py-3 px-4 text-center border-r border-gray-200 bg-gray-50">
                                                {{ number_format($w_marks, 1) }}</td>
                                        @endforeach
                                        <td
                                            class="py-3 px-4 font-semibold text-orange-500 text-center border-r border-gray-200">
                                            {{ number_format($total_weighted, 1) }}%</td>
                                        <td class="py-3 px-4 text-center">
                                            <button onclick="deleteStudent({{ $student->id }})"
                                                class="text-red-500 hover:text-red-700 transition duration-200"
                                                title="Delete student results">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $('#resultsTable').DataTable({
                responsive: true,
                dom: '<"top"f>rt<"bottom"lip><"clear">',
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search students...",
                },
                pageLength: 100,
				
                order: [
                    [0, 'asc']
                ], // Sort by student ID
                initComplete: function() {
                    $('.dataTables_filter input').addClass(
                        'form-control border border-gray-300 rounded px-3 py-2');
                }
            });
        });

        function deleteStudent(studentId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will delete all results for this student in this module!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route('marks.destroy', $module->id) }}',
                        method: 'DELETE',
                        data: {
                            student_id: studentId,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                $(`tr[data-student-id="${studentId}"]`).fadeOut(300, function() {
                                    $(this).remove();
                                    // Renumber the rows
                                    $('#resultsTable tbody tr').each(function(index) {
                                        $(this).find('td:first').text(index + 1);
                                    });
                                });
                                Swal.fire('Deleted!', 'Student results have been deleted.', 'success');
                            } else {
                                Swal.fire('Error!', response.message ||
                                    'Failed to delete student results.', 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Error!', 'Failed to delete student results.', 'error');
                        }
                    });
                }
            });
        }

        function exportToExcel() {
            // Simple table to Excel export
            const table = document.getElementById('resultsTable');
            const wb = XLSX.utils.table_to_book(table);
            XLSX.writeFile(wb, `{{ $module->semester->name }}_{{ $module->module_code }}_results.xlsx`);
        }
    </script>

    <!-- Include XLSX library for Excel export -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
@endpush
