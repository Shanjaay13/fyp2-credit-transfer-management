@extends('admin.layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Student Achievement Report</h1>
                <p class="text-gray-600">Select a student to analyze their CLO & PLO achievements across all enrolled
                    modules.</p>
            </div>

            <form method="POST" action="{{ route('achievement.student.result') }}" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Student Filter -->
                    <div class="space-y-2 md:col-span-2">
                        <label for="student_id" class="block text-sm font-medium text-gray-700">
                            Student
                        </label>
                        <select name="student_id" id="student_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select a Student</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">
                                    {{ $student->student_id }} ({{ $student->student_name ?? 'Not Found' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-col sm:flex-row gap-4 pt-4 border-t border-gray-200">
                    <button type="submit"
                        class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md shadow-sm hover:bg-blue-700 focus:ring-2 focus:ring-blue-500">
                        <i class="fas fa-user-graduate mr-2"></i>
                        View Achievement
                    </button>

                    <button type="reset"
                        class="px-6 py-2 bg-gray-500 text-white font-medium rounded-md shadow-sm hover:bg-gray-600">
                        <i class="fas fa-redo mr-2"></i>
                        Clear
                    </button>
                </div>
            </form>

            <!-- Instructions -->
            <div class="mt-8 p-4 bg-blue-50 border border-blue-200 rounded-md">
                <h3 class="text-sm font-medium text-blue-800 mb-2">Instructions:</h3>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Select a student to view their CLO & PLO achievement breakdown</li>
                    <li>• CLO achievements are based on assessment performance (≥50% = Achieved)</li>
                    <li>• PLO achievements are aggregated from mapped CLOs</li>
                    <li>• You can filter by intake or programme before selecting a student</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
