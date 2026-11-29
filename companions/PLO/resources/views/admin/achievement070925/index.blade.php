@extends('admin.layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">CLO & PLO Achievement Report</h1>
                <p class="text-gray-600">Filter and analyze Course Learning Outcomes (CLO) and Program Learning Outcomes
                    (PLO) achievements based on assessment results.</p>
            </div>

            <form method="POST" action="{{ route('admin.achievement.filter') }}" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Semester Filter -->
                    <div class="space-y-2">
                        <label for="semester_id" class="block text-sm font-medium text-gray-700">
                            Semester
                        </label>
                        <select name="semester_id" id="semester_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Semesters</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}"
                                    {{ old('semester_id') == $semester->id ? 'selected' : '' }}>
                                    {{ $semester->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Add this new Programme Filter -->
                    <div class="space-y-2">
                        <label for="programme_id" class="block text-sm font-medium text-gray-700">
                            Programme
                        </label>
                        <select name="programme_id" id="programme_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Programmes</option>
                            @foreach ($programmes as $programme)
                                <option value="{{ $programme->id }}"
                                    {{ old('programme_id') == $programme->id ? 'selected' : '' }}>
                                    {{ $programme->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Module Filter -->
                    <div class="space-y-2">
                        <label for="module_id" class="block text-sm font-medium text-gray-700">
                            Module
                        </label>
                        <select name="module_id" id="module_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Modules</option>
                            @foreach ($modules as $module)
                                <option value="{{ $module->id }}" {{ old('module_id') == $module->id ? 'selected' : '' }}>
                                    {{ $module->module_code }} - {{ $module->module_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Filter Actions -->
                <div class="flex flex-col sm:flex-row gap-4 pt-4 border-t border-gray-200">
                    <button type="submit"
                        class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                        <i class="fas fa-chart-bar mr-2"></i>
                        Generate Report
                    </button>

                    <button type="button"
                        onclick="document.getElementById('semester_id').selectedIndex = 0; document.getElementById('module_id').selectedIndex = 0; document.getElementById('assessment_id').selectedIndex = 0;"
                        class="px-6 py-2 bg-gray-500 text-white font-medium rounded-md shadow-sm hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors">
                        <i class="fas fa-redo mr-2"></i>
                        Clear Filters
                    </button>
                </div>
            </form>

            <!-- Instructions -->
            <div class="mt-8 p-4 bg-blue-50 border border-blue-200 rounded-md">
                <h3 class="text-sm font-medium text-blue-800 mb-2">Instructions:</h3>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Select filters to narrow down your analysis scope</li>
                    <li>• CLO achievements are calculated based on assessment pass rates (≥50% marks)</li>
                    <li>• PLO achievements are derived from mapped CLO achievements</li>
                    <li>• Leave filters empty to analyze all available data</li>
                </ul>
            </div>
        </div>
    </div>

    <style>
        .container {
            max-width: 1200px;
        }

        select:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        button:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
    </style>
@endsection
