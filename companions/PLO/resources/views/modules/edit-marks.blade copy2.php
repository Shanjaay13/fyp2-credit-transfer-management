@extends('layouts.app')

@section('indexLecturer')
<div class="flex flex-col w-full pl-0 md:p-4 md:space-y-4">

    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-orange-500">Edit Student Marks</h1>
                <div class="flex space-x-4">
                    <a href="{{ route('modules.index', $module->id) }}" 
                       class="bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-arrow-left mr-2"></i> Back
                    </a>
                    <button type="button" onclick="addStudentRow()" 
                            class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-plus mr-2"></i> Add Student
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('marks.update', $module->id) }}">
                @csrf
                @method('PUT')
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white rounded-lg overflow-hidden" id="marksTable">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th class="py-3 px-4 text-left">Student ID</th>
                                <th class="py-3 px-4 text-left">Student Name</th>
                                @foreach($assessments as $assessment)
                                    <th colspan="2" class="text-center bg-orange-100 text-gray-800">
                                        {{ $assessment->assessment_name }}
                                        <div class="text-sm">{{ $assessment->weightage }}%</div>
                                    </th>
                                @endforeach
                                <th class="py-3 px-4 text-left">Action</th>
                            </tr>
                            <tr>
                                <th></th>
                                <th></th>
                                @foreach($assessments as $assessment)
                                    <th class="py-2 px-4">Marks (/100)</th>
                                    <th class="py-2 px-4">Weighted</th>
                                @endforeach
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4">{{ $student->student_id }}</td>
                                    <td class="py-3 px-4">
                                        <input type="text" class="w-full px-3 py-2 border rounded" 
                                               name="student_name[{{ $student->id }}]" 
                                               value="{{ $student->student_name }}" required>
                                    </td>
                                    @foreach($assessments as $assessment)
                                        @php
                                            $result = $student->results->firstWhere('assessment_id', $assessment->id);
                                            $o_marks = $result ? $result->o_marks : 0;
                                            $w_marks = $result ? $result->w_marks : 0;
                                        @endphp
                                        <td class="py-3 px-4">
                                            <input type="number" step="0.01" class="w-20 px-3 py-2 border rounded text-center"
                                                   name="students[{{ $student->id }}][{{ $assessment->id }}][o_marks]"
                                                   value="{{ $o_marks }}"
                                                   data-assessment="{{ $assessment->id }}"
                                                   data-weight="{{ $assessment->weightage }}"
                                                   oninput="calculateWeighted(this)" required>
                                        </td>
                                        <td class="py-3 px-4 bg-gray-100">
                                            <input type="number" step="0.01" class="w-20 px-3 py-2 border rounded text-center bg-gray-100"
                                                   name="students[{{ $student->id }}][{{ $assessment->id }}][w_marks]"
                                                   data-assessment="{{ $assessment->id }}"
                                                   value="{{ $w_marks }}" readonly>
                                            <input type="hidden"
                                                   name="students[{{ $student->id }}][{{ $assessment->id }}][weightage]"
                                                   value="{{ $assessment->weightage }}">
                                        </td>
                                    @endforeach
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

                <div class="flex justify-end mt-6">
                    <button type="submit" 
                            class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    function calculateWeighted(input) {
        const row = input.closest('tr');
        const weight = parseFloat(input.dataset.weight);
        const assessmentId = input.dataset.assessment;
        const weightedInput = row.querySelector(`input[name$="[${assessmentId}][w_marks]"]`);
        const value = parseFloat(input.value) || 0;
        weightedInput.value = (value * weight / 100).toFixed(2);
    }

    function addStudentRow() {
        const table = document.getElementById('marksTable').getElementsByTagName('tbody')[0];
        const rowCount = table.rows.length;
        const newRow = table.insertRow();

        newRow.innerHTML = `
            <td><input type="number" class="w-full px-3 py-2 border rounded" 
                       name="new_students[${rowCount}][id]" required></td>
            <td><input type="text" class="w-full px-3 py-2 border rounded" 
                       name="new_students[${rowCount}][name]" required></td>
            @foreach($assessments as $assessment)
                <td><input type="number" step="0.01" class="w-20 px-3 py-2 border rounded text-center"
                           name="students[new_${rowCount}][{{ $assessment->id }}][o_marks]"
                           data-assessment="{{ $assessment->id }}"
                           data-weight="{{ $assessment->weightage }}"
                           oninput="calculateWeighted(this)" required></td>
                <td class="bg-gray-100">
                    <input type="number" step="0.01" class="w-20 px-3 py-2 border rounded text-center bg-gray-100"
                           name="students[new_${rowCount}][{{ $assessment->id }}][w_marks]"
                           data-assessment="{{ $assessment->id }}"
                           readonly>
                    <input type="hidden"
                           name="students[new_${rowCount}][{{ $assessment->id }}][weightage]"
                           value="{{ $assessment->weightage }}">
                </td>
            @endforeach
            <td class="text-center">
                <button type="button" onclick="removeRow(this)" 
                        class="text-red-500 hover:text-red-700">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
    }

    function removeRow(button) {
        if (confirm('Are you sure you want to remove this student?')) {
            const row = button.closest('tr');
            row.parentNode.removeChild(row);
        }
    }
</script>
@endsection