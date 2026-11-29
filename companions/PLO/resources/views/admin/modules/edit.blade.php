@extends('admin.layouts.app')

@section('title', 'Edit Module')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="mb-5">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Edit Module</h3>
                        <p class="mt-1 text-sm text-gray-500">Update module information.</p>
                    </div>

                    <form action="{{ route('admin.modules.update', $module->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <!-- Module Code -->
                            <div>
                                <label for="module_code" class="block text-sm font-medium text-gray-700">
                                    Module Code <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="module_code" id="module_code"
                                    value="{{ old('module_code', $module->module_code) }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm @error('module_code') border-red-300 @enderror"
                                    required>
                                @error('module_code')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Lecturer -->
                            <div>
                                <label for="lect_id" class="block text-sm font-medium text-gray-700">
                                    Lecturer <span class="text-red-500">*</span>
                                </label>
                                <select name="lect_id" id="lect_id"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm @error('lect_id') border-red-300 @enderror"
                                    required>
                                    <option value="">Select Lecturer</option>
                                    @foreach ($lecturers as $lecturer)
                                        <option value="{{ $lecturer->id }}"
                                            {{ old('lect_id', $module->lect_id) == $lecturer->id ? 'selected' : '' }}>
                                            {{ $lecturer->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('lect_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Module Name -->
                            <div class="sm:col-span-2">
                                <label for="module_name" class="block text-sm font-medium text-gray-700">
                                    Module Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="module_name" id="module_name"
                                    value="{{ old('module_name', $module->module_name) }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm @error('module_name') border-red-300 @enderror"
                                    required>
                                @error('module_name')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Semester -->
                            <div>
                                <label for="semester_id" class="block text-sm font-medium text-gray-700">
                                    Semester <span class="text-red-500">*</span>
                                </label>
                                <select name="semester_id" id="semester_id"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm @error('semester_id') border-red-300 @enderror"
                                    required>
                                    <option value="">Select Semester</option>
                                    @foreach ($semesters as $semester)
                                        <option value="{{ $semester->id }}"
                                            {{ old('semester_id', $module->semester_id) == $semester->id ? 'selected' : '' }}>
                                            {{ $semester->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('semester_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Number of Assessments -->
                            <div>
                                <label for="num_assessments" class="block text-sm font-medium text-gray-700">
                                    Number of Assessments
                                </label>
                                <input type="number" name="num_assessments" id="num_assessments"
                                    value="{{ old('num_assessments', $module->num_assessments) }}" min="1"
                                    max="10"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm @error('num_assessments') border-red-300 @enderror">
                                @error('num_assessments')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="{{ route('admin.modules.index') }}"
                                class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Cancel
                            </a>
                            <button type="submit"
                                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Update Module
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
