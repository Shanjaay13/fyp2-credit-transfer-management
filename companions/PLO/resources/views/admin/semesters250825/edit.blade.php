@extends('admin.layouts.app')

@section('title', 'Edit Semester')

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8">
    <h1 class="text-xl font-semibold text-gray-900 mb-6">Edit Semester</h1>
    <form action="{{ route('admin.semesters.update', $semester->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Semester Name</label>
            <input type="text" name="name" id="name" value="{{ old('name', $semester->name) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
        </div>
        <div>
            <button type="submit" class="inline-flex justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">Update</button>
            <a href="{{ route('admin.semesters.index') }}" class="ml-4 text-sm text-gray-600 hover:text-gray-900">Cancel</a>
        </div>
    </form>
</div>
@endsection
