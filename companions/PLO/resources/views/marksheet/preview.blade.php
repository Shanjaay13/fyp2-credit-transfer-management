@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white shadow-lg rounded-lg p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Review Import Data</h1>

            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800">Please Review Before Importing</h3>
                        <p class="mt-1 text-sm text-yellow-700">
                            Please review all the extracted data below and make any necessary corrections before confirming
                            the import.
                        </p>
                    </div>
                </div>
            </div>

            <form action="{{ route('marksheet.confirm') }}" method="POST" id="importForm">
                @csrf
                <input type="hidden" name="temp_file_path" value="{{ $filePath }}">

                <!-- Module Information -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Module Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="module_code" class="block text-sm font-medium text-gray-700">Module Code</label>
                            <input type="text" name="module_code" id="module_code"
                                value="{{ $extractedData['module']['module_code'] }}"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                required>
                        </div>
                        <div>
                            <label for="module_name" class="block text-sm font-medium text-gray-700">Module Name</label>
                            <input type="text" name="module_name" id="module_name"
                                value="{{ $extractedData['module']['module_name'] }}"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                required>
                        </div>
                        <div>
                            <label for="semester" class="block text-sm font-medium text-gray-700">Semester</label>
                            <select name="semester" id="semester"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                required>
                                @foreach ($semesters as $semester)
                                    <option value="{{ $semester->name }}"
                                        {{ $extractedData['module']['semester'] == $semester->name ? 'selected' : '' }}
                                        data-id="{{ $semester->id }}">
                                        {{ $semester->name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="semester_id" id="semester_id"
                                value="{{ $extractedData['module']['semester_id'] ?? '' }}">
                        </div>
                        <div>
                            <label for="num_assessments" class="block text-sm font-medium text-gray-700">Number of
                                Assessments</label>
                            <input type="number" name="num_assessments" id="num_assessments"
                                value="{{ $extractedData['module']['num_assessments'] }}" min="1" max="10"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Assessments -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Assessments</h3>
                    <div id="assessments-container">
                        @foreach ($extractedData['assessments'] as $index => $assessment)
                            <div class="assessment-item border border-gray-200 rounded-md p-3 mb-3 bg-white">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Assessment Name</label>
                                        <input type="text" name="assessments[{{ $index }}][name]"
                                            value="{{ $assessment['name'] }}"
                                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            required>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Weight (%)</label>
                                        <input type="number" name="assessments[{{ $index }}][weight]"
                                            value="{{ $assessment['weight'] }}" min="0" max="100"
                                            step="0.01"
                                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            required>
                                    </div>
                                    <div class="flex items-center">
                                        <input type="checkbox" name="assessments[{{ $index }}][is_final]"
                                            value="1" {{ $assessment['is_final'] ? 'checked' : '' }}
                                            class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                        <label class="ml-2 block text-sm text-gray-700">Final Assessment</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Students and Marks -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        Students and Marks
                        <span class="text-sm text-gray-600">({{ count($extractedData['students']) }} students found)</span>
                    </h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Student ID</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Student Name</th>
                                    @foreach ($extractedData['assessments'] as $index => $assessment)
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            {{ $assessment['name'] }}
                                        </th>
                                    @endforeach
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($extractedData['students'] as $studentIndex => $student)
                                    <tr class="{{ !$student['exists_in_db'] ? 'bg-red-50' : '' }}">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input type="text" name="students[{{ $studentIndex }}][student_id]"
                                                value="{{ $student['student_id'] }}"
                                                class="block w-full border border-gray-300 rounded-md shadow-sm py-1 px-2 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                                required>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input type="text" name="students[{{ $studentIndex }}][student_name]"
                                                value="{{ $student['student_name'] }}"
                                                class="block w-full border border-gray-300 rounded-md shadow-sm py-1 px-2 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                                required>
                                        </td>

                                        {{-- Render marks only for defined assessments --}}
                                        @foreach ($extractedData['assessments'] as $markIndex => $assessment)
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <input type="number"
                                                    name="students[{{ $studentIndex }}][marks][{{ $markIndex }}]"
                                                    value="{{ $student['marks'][$markIndex] ?? '' }}" min="0"
                                                    max="100" step="0.01"
                                                    class="block w-full border border-gray-300 rounded-md shadow-sm py-1 px-2 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                            </td>
                                        @endforeach

                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            @if ($student['exists_in_db'])
                                                <span
                                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    Found in DB
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                    Not Found
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @php
                        $notFoundCount = collect($extractedData['students'])->where('exists_in_db', false)->count();
                    @endphp

                    @if ($notFoundCount > 0)
                        <div class="mt-4 bg-red-50 border border-red-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">Students Not Found</h3>
                                    <p class="mt-1 text-sm text-red-700">
                                        {{ $notFoundCount }} student(s) were not found in the database and will be skipped
                                        during import.
                                        Please ensure these students are registered in the system before importing.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-between items-center pt-6">
                    <a href="{{ route('modules.index') }}"
                        class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Cancel
                    </a>
                    <button type="submit"
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Confirm Import
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Update semester_id when semester dropdown changes
            const semesterSelect = document.getElementById('semester');
            const semesterIdInput = document.getElementById('semester_id');

            semesterSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                semesterIdInput.value = selectedOption.getAttribute('data-id');
            });

            // Add validation for total weight
            const form = document.getElementById('importForm');
            form.addEventListener('submit', function(e) {
                const weightInputs = document.querySelectorAll('input[name*="[weight]"]');
                let totalWeight = 0;

                weightInputs.forEach(input => {
                    totalWeight += parseFloat(input.value) || 0;
                });

                if (totalWeight !== 100) {
                    e.preventDefault();
                    alert('Total assessment weights must equal 100%. Current total: ' + totalWeight + '%');
                }
            });
        });
    </script>
@endsection
