@extends('admin.layouts.app')

@section('title', 'Add Semester')

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8">
    <h1 class="text-xl font-semibold text-gray-900 mb-6">Add Semester</h1>
    <form action="{{ route('admin.semesters.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Month -->
        <div>
            <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
            <select name="month" id="month" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                <option value="">-- Select Month --</option>
                <option value="Jan">January</option>
                <option value="May">May</option>
                <option value="Sept">September</option>
            </select>
        </div>

        <!-- Year -->
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Year</label>
            <input type="number" name="year" id="year" min="2000" max="2100"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                   placeholder="e.g. 2023" required>
        </div>

        <!-- Buttons -->
        <div>
            <button type="submit" class="inline-flex justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">Save</button>
            <a href="{{ route('admin.semesters.index') }}" class="ml-4 text-sm text-gray-600 hover:text-gray-900">Cancel</a>
        </div>
    </form>
</div>
@endsection
