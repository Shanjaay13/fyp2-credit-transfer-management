@extends('admin.layouts.app')

@section('title', 'Edit CLO')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="mb-5">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Edit Course Learning Outcome</h3>
                        <p class="mt-1 text-sm text-gray-500">Update CLO information for {{ $clo->module->module_name }}.</p>
                    </div>

                    <form action="{{ route('admin.clos.update', $clo->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <!-- Module -->
                        <div class="grid grid-cols-1 gap-6">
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
                                            {{ old('module_id', isset($clo) ? $clo->module_id : '') == $module->id ? 'selected' : '' }}>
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

                            <!-- CLO Code -->
                            <div>
                                <label for="clo_code" class="block text-sm font-medium text-gray-700">
                                    CLO Code <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="clo_number" id="clo_code"
                                    value="{{ old('clo_code', $clo->clo_number) }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('clo_code') border-red-300 @enderror"
                                    placeholder="e.g., CLO1, CLO2" required>
                                @error('clo_code')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-gray-500">Enter the identifier for this CLO (e.g., CLO1, CLO2,
                                    etc.)</p>
                            </div>

                            <!-- Description -->
                            <!--div>
                                    <label for="description" class="block text-sm font-medium text-gray-700">
                                        Description <span class="text-red-500">*</span>
                                    </label>
                                    <textarea name="description" id="description" rows="4"
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('description') border-red-300 @enderror"
                                        placeholder="Describe what students should be able to do upon completion of this course..." required>{{ old('description', $clo->clo_desc) }}</textarea>
                                    @error('description')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
                                    <p class="mt-1 text-xs text-gray-500">Provide a detailed description of the learning outcome
                                    </p>
                                </div-->

                            <!-- Associated PLOs (changed to checkboxes) -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">
                                    Linked PLOs <span class="text-red-500">*</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500 mb-2">Select all PLOs that this CLO contributes to</p>

                                <div class="mt-2 space-y-2">
                                    @foreach ($plos as $plo)
                                        <div class="relative flex items-start">
                                            <div class="flex items-center h-5">
                                                <input id="plo_{{ $plo->id }}" name="plos[]" type="checkbox"
                                                    value="{{ $plo->id }}"
                                                    {{ in_array($plo->id, old('plos', $clo->plos->pluck('id')->toArray() ?? [])) ? 'checked' : '' }}
                                                    class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                            </div>
                                            <div class="ml-3 text-sm">
                                                <label for="plo_{{ $plo->id }}" class="font-medium text-gray-700">
                                                    {{ $plo->plo_code }} - {{ Str::limit($plo->description, 50) }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @error('plos')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="{{ route('admin.clos.index') }}"
                                class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Cancel
                            </a>
                            <button type="submit"
                                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Update CLO
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
