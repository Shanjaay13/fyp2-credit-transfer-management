@extends('admin.layouts.app')

@section('title', 'Edit Student')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="mb-5">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Edit Student Information</h3>
                        <p class="mt-1 text-sm text-gray-500">Update student details.</p>
                    </div>

                    <form action="{{ route('admin.students.update', $student->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <!-- Student ID -->
                            <div>
                                <label for="student_id" class="block text-sm font-medium text-gray-700">
                                    Student ID <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="student_id" id="student_id"
                                    value="{{ old('student_id', $student->student_id) }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm @error('student_id') border-red-300 @enderror"
                                    required>
                                @error('student_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Student Name -->
                            <div>
                                <label for="student_name" class="block text-sm font-medium text-gray-700">
                                    Full Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="student_name" id="student_name"
                                    value="{{ old('student_name', $student->student_name) }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm @error('student_name') border-red-300 @enderror"
                                    required>
                                @error('student_name')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Programme -->
                            <div>
                                <label for="programme" class="block text-sm font-medium text-gray-700">
                                    Programme <span class="text-red-500">*</span>
                                </label>
                                <select name="programme" id="programme"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm @error('programme') border-red-300 @enderror"
                                    required>
                                    <option value="">Select Programme</option>
                                    @foreach ($programmes as $programme)
                                        <option value="{{ $programme->id }}"
                                            {{ old('programme', $student->programme) == $programme->id ? 'selected' : '' }}>
                                            {{ $programme->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('programme')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>


                            <!-- Semester Intake -->
                            <div>
                                <label for="semester_id" class="block text-sm font-medium text-gray-700">
                                    Semester Intake <span class="text-red-500">*</span>
                                </label>
                                <select name="semester_id" id="semester_id" required
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-purple-500 focus:border-purple-500 sm:text-sm @error('semester_id') border-red-300 @enderror">
                                    <option value="">Select Semester</option>
                                    @foreach ($semesters as $semester)
                                        <option value="{{ $semester->id }}"
                                            {{ old('semester_id', $student->semester_id) == $semester->id ? 'selected' : '' }}>
                                            {{ $semester->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('semester_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>


                            <div class="mt-6 flex justify-end space-x-3">
                                <a href="{{ route('admin.students.index') }}"
                                    class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">
                                    Cancel
                                </a>
                                <button type="submit"
                                    class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">
                                    Update Student
                                </button>
                            </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
