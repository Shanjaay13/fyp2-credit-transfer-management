@extends('admin.layouts.app')

@section('title', 'Create PLO')

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
        <div class="bg-white shadow sm:rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="mb-5">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Create New Program Learning Outcome</h3>
                    <p class="mt-1 text-sm text-gray-500">Define a new PLO for the program.</p>
                </div>

                <form action="{{ route('admin.plos.store') }}" method="POST">
                    @csrf
                    
                    <div class="grid grid-cols-1 gap-6">
                        <!-- PLO Code -->
                        <div>
                            <label for="plo_code" class="block text-sm font-medium text-gray-700">
                                PLO Code <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   name="plo_code" 
                                   id="plo_code" 
                                   value="{{ old('plo_code') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('plo_code') border-red-300 @enderror"
                                   placeholder="e.g., PLO1, PLO2, PLO3"
                                   required>
                            @error('plo_code')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">Enter a unique identifier for this PLO (e.g., PLO1, PLO2, etc.)</p>
                        </div>

                        <!-- Description -->
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700">
                                Description <span class="text-red-500">*</span>
                            </label>
                            <textarea name="description" 
                                      id="description" 
                                      rows="4"
                                      class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('description') border-red-300 @enderror"
                                      placeholder="Describe what students should be able to do upon completion of the program..."
                                      required>{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">Provide a detailed description of the learning outcome</p>
                        </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="{{ route('admin.plos.index') }}" 
                           class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Cancel
                        </a>
                        <button type="submit" 
                                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Create PLO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection