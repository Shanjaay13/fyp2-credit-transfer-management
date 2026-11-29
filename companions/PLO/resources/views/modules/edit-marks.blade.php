@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-6">
                <div class="flex items-center">
                    <a href="{{ route('marks.show', $module->id) }}"
                        class="text-orange-500 hover:text-orange-600 mr-3 text-2xl">
                        <i class="fas fa-arrow-circle-left"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-orange-500">Edit Student Marks</h1>
                        <p class="text-gray-600">{{ $module->module_name }} ({{ $module->module_code }})</p>
                    </div>
                </div>
                <button onclick="addStudentRow()"
                    class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-plus mr-2"></i>Add Student
                </button>
            </div>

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

            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('marks.update', $module->id) }}" id="marksForm">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200" id="marksTable">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th rowspan="2" class="py-3 px-4 border-r border-gray-700">Student ID</th>
                                <th rowspan="2" class="py-3 px-4 border-r border-gray-700">Student Name</th>
                                @foreach ($assessments as $assessment)
                                    <th colspan="2" class="py-3 px-4 text-center border-r border-gray-700">
                                        {{ $assessment->assessment_name }}
                                        <div class="text-sm mt-1">
                                            <span
                                                class="bg-orange-500 text-white px-2 py-1 rounded text-xs">{{ $assessment->weightage }}%</span>
                                        </div>
                                    </th>
                                @endforeach
                                <th rowspan="2" class="py-3 px-4 text-center">Total</th>
                                <th rowspan="2" class="py-3 px-4 text-center">Action</th>
                            </tr>
                            <tr>
                                @foreach ($assessments as $assessment)
                                    <th class="py-2 px-4 bg-gray-700 border-r border-gray-600">Marks</th>
                                    <th class="py-2 px-4 bg-gray-700 border-r border-gray-600">Weighted</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                <tr class="border-b border-gray-200 hover:bg-gray-50" data-student-id="{{ $student->id }}">
                                    <td class="py-3 px-4 border-r">
                                        <input type="text" name="students[{{ $student->id }}][student_id]"
                                            value="{{ $student->student_id }}"
                                            class="w-full border rounded px-2 py-1 focus:border-orange-500 focus:outline-none"
                                            required>
                                    </td>
                                    <td class="py-3 px-4 border-r">
                                        <input type="text" name="students[{{ $student->id }}][student_name]"
                                            value="{{ $student->student_name }}"
                                            class="w-full border rounded px-2 py-1 focus:border-orange-500 focus:outline-none"
                                            required>
                                    </td>
                                    @php $row_total = 0; @endphp
                                    @foreach ($assessments as $assessment)
                                        @php
                                            $result = $student->results->firstWhere('assessment_id', $assessment->id);
                                            $o_marks = $result?->o_marks ?? 0;
                                            $w_marks = $result?->w_marks ?? 0;
                                            $row_total += $w_marks;
                                        @endphp
                                        <td class="py-3 px-4 border-r">
                                            <input type="number" step="0.01" min="0" max="100"
                                                name="students[{{ $student->id }}][assessments][{{ $assessment->id }}][o_marks]"
                                                value="{{ $o_marks }}"
                                                class="w-20 text-center border rounded px-2 py-1 marks-input"
                                                data-weight="{{ $assessment->weightage }}"
                                                data-assessment="{{ $assessment->id }}" data-student="{{ $student->id }}"
                                                oninput="calculateWeighted(this)" required>
                                        </td>
                                        <td class="py-3 px-4 bg-gray-100 border-r">
                                            <input type="number" step="0.01"
                                                name="students[{{ $student->id }}][assessments][{{ $assessment->id }}][w_marks]"
                                                value="{{ $w_marks }}"
                                                class="w-20 text-center border rounded px-2 py-1 bg-gray-100 weighted-input"
                                                data-assessment="{{ $assessment->id }}" data-student="{{ $student->id }}"
                                                readonly>
                                        </td>
                                    @endforeach
                                    <td class="py-3 px-4 text-center border-r">
                                        <span class="total-display font-semibold text-orange-500"
                                            data-student="{{ $student->id }}">
                                            {{ number_format($row_total, 1) }}%
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button" onclick="removeRow(this)"
                                            class="text-red-500 hover:text-red-700">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-between items-center mt-6">
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i> Weighted marks are auto-calculated.
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('marks.show', $module->id) }}"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.allStudents = @json($allStudents);
        window.assessments = @json($assessments);

        function calculateWeighted(input) {
            const weight = parseFloat(input.dataset.weight);
            const value = parseFloat(input.value) || 0;
            const assessmentId = input.dataset.assessment;
            const studentId = input.dataset.student;
            const weightedInput = document.querySelector(
                `.weighted-input[data-assessment="${assessmentId}"][data-student="${studentId}"]`);
            if (weightedInput) {
                const weightedValue = (value * weight / 100);
                weightedInput.value = weightedValue.toFixed(2);
                updateStudentTotal(studentId);
            }
        }

        function updateStudentTotal(studentId) {
            const weightedInputs = document.querySelectorAll(`.weighted-input[data-student="${studentId}"]`);
            let total = 0;
            weightedInputs.forEach(input => {
                total += parseFloat(input.value) || 0;
            });
            const totalDisplay = document.querySelector(`.total-display[data-student="${studentId}"]`);
            if (totalDisplay) {
                totalDisplay.textContent = total.toFixed(1) + '%';
            }
        }

        function fillStudentData(select, rowId) {
            const student = window.allStudents.find(s => s.id == select.value);
            if (student) {
                document.getElementById(`student_id_${rowId}`).value = student.student_id;
                document.getElementById(`student_name_${rowId}`).value = student.student_name;
            }
        }

        function addStudentRow() {
            const table = document.querySelector('#marksTable tbody');
            const newRowId = Date.now();
            const row = document.createElement('tr');
            row.className = 'border-b hover:bg-gray-50';

            let html = `
        <td class="py-3 px-4 border-r">
            <select name="new_students[${newRowId}][student_db_id]" onchange="fillStudentData(this, ${newRowId})"
                class="w-full border rounded px-2 py-1 focus:border-orange-500">
                <option value="">-- Select Student --</option>`;
            window.allStudents.forEach(student => {
                html += `<option value="${student.id}">${student.student_id} - ${student.student_name}</option>`;
            });
            html += `</select>
            <input type="hidden" name="new_students[${newRowId}][student_id]" id="student_id_${newRowId}">
        </td>
        <td class="py-3 px-4 border-r">
            <input type="text" name="new_students[${newRowId}][student_name]" id="student_name_${newRowId}" class="w-full border rounded px-2 py-1" readonly>
        </td>`;

            window.assessments.forEach(assessment => {
                html += `
            <td class="py-3 px-4 border-r">
                <input type="number" step="0.01" min="0" max="100"
                    name="new_students[${newRowId}][assessments][${assessment.id}][o_marks]"
                    class="w-20 text-center border rounded px-2 py-1 marks-input"
                    data-weight="${assessment.weightage}" data-assessment="${assessment.id}" data-student="new_${newRowId}"
                    oninput="calculateWeighted(this)">
            </td>
            <td class="py-3 px-4 bg-gray-100 border-r">
                <input type="number" step="0.01"
                    name="new_students[${newRowId}][assessments][${assessment.id}][w_marks]"
                    class="w-20 text-center border rounded px-2 py-1 bg-gray-100 weighted-input"
                    data-assessment="${assessment.id}" data-student="new_${newRowId}" readonly>
            </td>`;
            });

            html += `
        <td class="py-3 px-4 text-center border-r">
            <span class="total-display font-semibold text-orange-500" data-student="new_${newRowId}">0.0%</span>
        </td>
        <td class="py-3 px-4 text-center">
            <button type="button" onclick="removeRow(this)" class="text-red-500 hover:text-red-700">
                <i class="fas fa-trash"></i>
            </button>
        </td>`;

            row.innerHTML = html;
            table.appendChild(row);
        }

        function removeRow(btn) {
            btn.closest('tr').remove();
        }
    </script>
@endpush