@extends('admin.layouts.app')

@section('title', 'Create CLO')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="mb-5">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Create New Course Learning Outcome</h3>
                        <p class="mt-1 text-sm text-gray-500">Define a new CLO for the course module.</p>
                    </div>

                    <form action="{{ route('admin.clos.store') }}" method="POST">
                        @csrf

                        <div class="grid grid-cols-1 gap-6">
                            <!-- Module Selection -->
                            <div class="sm:col-span-2">
                                <label for="module_id" class="block text-sm font-medium text-gray-700">
                                    Module <span class="text-red-500">*</span>
                                </label>
                                <select name="module_id" id="module_id"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm @error('module_id') border-red-300 @enderror"
                                    required>
                                    <option value="">Select Module</option>
                                    @foreach ($modules as $module)
                                        <option value="{{ $module->id }}"
                                            {{ old('module_id') == $module->id ? 'selected' : '' }}>
                                            {{ $module->module_code }} - {{ $module->module_name }}
                                            @if ($module->semester)
                                                ({{ $module->semester->name }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('module_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- CLO Number -->
                            <div>
                                <label for="clo_number" class="block text-sm font-medium text-gray-700">
                                    CLO Number <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="clo_number" id="clo_number" value="{{ old('clo_number') }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('clo_number') border-red-300 @enderror"
                                    placeholder="e.g., 1, 2, 3" required>
                                @error('clo_number')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-gray-500">Enter the numerical identifier for this CLO</p>
                            </div>

                            <!-- Description -->
                            <!--div>
                                    <label for="clo_desc" class="block text-sm font-medium text-gray-700">
                                        Description <span class="text-red-500">*</span>
                                    </label>
                                    <textarea name="clo_desc" id="clo_desc" rows="4"
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('clo_desc') border-red-300 @enderror"
                                        placeholder="Describe what students should be able to do upon completion of this module..." required>{{ old('clo_desc') }}</textarea>
                                    @error('clo_desc')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
                                    <p class="mt-1 text-xs text-gray-500">Provide a detailed description of the learning outcome
                                    </p>
                                </div-->
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="{{ route('admin.clos.index') }}"
                                class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Cancel
                            </a>
                            <button type="submit"
                                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Create CLO
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
