@extends('admin.layouts.app')

@section('title', 'Assessments')

@section('content')
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="sm:flex sm:items-center justify-between mb-4">
            <div class="sm:flex-auto">
                <h1 class="text-xl font-semibold text-gray-900">Assessments</h1>
                <p class="mt-1 text-sm text-gray-600">Browse and manage assessment data.</p>
            </div>
            <div>
                <a href="{{ route('admin.assessments.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">
                    + Add Assessment
                </a>
            </div>
        </div>

        {{-- Filter and Search --}}
        <form method="GET" action="{{ route('admin.assessments.index') }}"
            class="mb-4 flex flex-col sm:flex-row flex-wrap items-end gap-4">
            {{-- Search Input --}}
            <div class="w-full sm:w-1/4">
                <label for="search" class="block text-sm font-medium text-gray-700">Search</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring focus:border-blue-300"
                    placeholder="Search assessments...">
            </div>

            {{-- Assessment Type Filter --}}
            <div class="w-full sm:w-1/4">
                <label for="is_final" class="block text-sm font-medium text-gray-700">Assessment Type</label>
                <select name="is_final" id="is_final"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring focus:border-blue-300">
                    <option value="">All Types</option>
                    <option value="0" {{ request('is_final') === '0' ? 'selected' : '' }}>Coursework</option>
                    <option value="1" {{ request('is_final') === '1' ? 'selected' : '' }}>Final Assessment</option>
                </select>
            </div>

            {{-- Module Filter (Optional) --}}
            <div class="w-full sm:w-1/4">
                <label for="module" class="block text-sm font-medium text-gray-700">Module</label>
                <select name="module" id="module"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring focus:border-blue-300">
                    <option value="">All Modules</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}" {{ request('module') == $module->id ? 'selected' : '' }}>
                            {{ $module->module_code }} - {{ $module->module_name }}
                            @if ($module->semester)
                                ({{ $module->semester->name }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Submit Button --}}
            <div class="w-full sm:w-auto">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                    Filter
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto bg-white border border-gray-200 rounded-lg shadow">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-700">Title</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-700">Type</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-700">Weightage (%)</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-700">Module</th>
                        <th class="relative px-6 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($assessments as $assessment)
                        <tr>
                            <td class="px-4 py-2">{{ $assessment->assessment_name }}</td>
                            <td class="px-4 py-2">
                                {{ $assessment->is_final ? 'Final Assessment' : 'Coursework' }}
                            </td>
                            <td class="px-4 py-2">{{ $assessment->weightage }}</td>
                            <td class="px-4 py-2">
                                {{ $assessment->module->module_code ?? '-' }} -
                                {{ $assessment->module->module_name ?? '-' }}
                                @if ($assessment->module && $assessment->module->semester)
                                    ({{ $assessment->module->semester->name }})
                                @endif
                            </td>

                            <td class="px-4 py-2 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <a href="{{ route('admin.assessments.edit', $assessment->id) }}"
                                        class="text-indigo-600 hover:text-indigo-900">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('admin.assessments.destroy', $assessment->id) }}" method="POST"
                                        class="inline confirm-submit">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-gray-500">No assessments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="mt-4">
            {{ $assessments->links() }}
        </div>
    </div>
@endsection
