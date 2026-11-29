@extends('admin.layouts.app')

@section('title', 'Create Assessment')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="mb-5">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Create New Assessment</h3>
                        <p class="mt-1 text-sm text-gray-500">Add a new assessment to a module.</p>
                    </div>

                    <form action="{{ route('admin.assessments.store') }}" method="POST">
                        @csrf

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <!-- Module -->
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

                            <!-- Assessment Name -->
                            <div>
                                <label for="assessment_name" class="block text-sm font-medium text-gray-700">
                                    Assessment Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="assessment_name" id="assessment_name"
                                    value="{{ old('assessment_name') }}"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm @error('assessment_name') border-red-300 @enderror"
                                    placeholder="e.g., Assignment 1, Midterm Exam" required>
                                @error('assessment_name')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Weightage -->
                            <div>
                                <label for="weightage" class="block text-sm font-medium text-gray-700">
                                    Weightage (%) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="weightage" id="weightage" value="{{ old('weightage') }}"
                                    min="1" max="100" step="0.01"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm @error('weightage') border-red-300 @enderror"
                                    placeholder="e.g., 20" required>
                                @error('weightage')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-gray-500">Enter the percentage weight of this assessment</p>
                            </div>

                            <!-- Assessment Type -->
                            <div>
                                <label for="is_final" class="block text-sm font-medium text-gray-700">
                                    Assessment Type <span class="text-red-500">*</span>
                                </label>
                                <select name="is_final" id="is_final"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm @error('is_final') border-red-300 @enderror"
                                    required>
                                    <option value="">Select Type</option>
                                    <option value="0" {{ old('is_final') === '0' ? 'selected' : '' }}>Coursework
                                    </option>
                                    <option value="1" {{ old('is_final') === '1' ? 'selected' : '' }}>Final Assessment
                                    </option>
                                </select>
                                @error('is_final')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Description -->
                            <div class="sm:col-span-2">
                                <label for="description" class="block text-sm font-medium text-gray-700">
                                    Description
                                </label>
                                <textarea name="description" id="description" rows="3"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-yellow-500 focus:border-yellow-500 sm:text-sm @error('description') border-red-300 @enderror"
                                    placeholder="Optional description of the assessment...">{{ old('description') }}</textarea>
                                @error('description')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- CLO Mapping Section -->
                        <div class="mt-8 border-t border-gray-200 pt-6">
                            <h4 class="text-md font-medium text-gray-900 mb-4">Course Learning Outcomes (CLO) Mapping</h4>

                            <div id="clo-section" class="space-y-3">
                                <p class="text-sm text-gray-500">Select the module first to load available CLOs</p>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="{{ route('admin.assessments.index') }}"
                                class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                Cancel
                            </a>
                            <button type="submit"
                                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                Create Assessment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('module_id').addEventListener('change', function() {
                const moduleId = this.value;
                const closSection = document.getElementById('clo-section');

                if (!moduleId) {
                    closSection.innerHTML =
                        '<p class="text-sm text-gray-500">Select the module first to load available CLOs</p>';
                    return;
                }

                // Fetch CLOs for the selected module
                fetch(`/admin/modules/${moduleId}/clos`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.clos && data.clos.length > 0) {
                            let html = '<div class="grid grid-cols-2 gap-3">';
                            data.clos.forEach(clo => {
                                html += `
                            <label class="flex items-center">
                                <input type="checkbox" name="clos[]" value="${clo.id}" class="rounded border-gray-300 text-yellow-600 shadow-sm focus:border-yellow-300 focus:ring focus:ring-yellow-200 focus:ring-opacity-50">
                                <span class="ml-2 text-sm text-gray-700">CLO${clo.clo_number}: ${clo.clo_desc}</span>
                            </label>
                        `;
                            });
                            html += '</div>';
                            closSection.innerHTML = html;
                        } else {
                            closSection.innerHTML =
                                '<p class="text-sm text-gray-500">No CLOs defined for this module yet.</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        closSection.innerHTML =
                            '<p class="text-sm text-red-600">Error loading CLOs. Please try again.</p>';
                    });
            });
        </script>
    @endpush
@endsection
