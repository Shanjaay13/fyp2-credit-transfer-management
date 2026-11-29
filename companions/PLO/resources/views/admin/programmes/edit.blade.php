@extends('admin.layouts.app')

@section('title', 'Edit Programme')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900 mb-6">Edit Programme</h1>

        <form action="{{ route('admin.programmes.update', $programme->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="id" class="block text-sm font-medium text-gray-700">Programme ID</label>
                <input type="text" name="id" id="id" value="{{ old('id', $programme->id) }}" readonly
                    class="mt-1 block w-full rounded-md bg-gray-100 border-gray-300 shadow-sm sm:text-sm">
            </div>

            <div>
                <label for="full_name" class="block text-sm font-medium text-gray-700">Programme Name</label>
                <input type="text" name="full_name" id="full_name" value="{{ old('full_name', $programme->full_name) }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    required>
            </div>

            <div>
                <button type="submit"
                    class="inline-flex justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
                    Update Programme
                </button>
                <a href="{{ route('admin.programmes.index') }}"
                    class="ml-4 text-sm text-gray-600 hover:text-gray-900">Cancel</a>
            </div>
        </form>
    </div>
@endsection
