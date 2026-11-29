<form action="{{ $action }}" method="POST" class="space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <!-- Lecturer -->
        <div>
            <label for="lect_id" class="block text-sm font-medium text-gray-700">Lecturer *</label>
            <select name="lect_id" id="lect_id" required
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <option value="">Select Lecturer</option>
                @foreach($lecturers as $lecturer)
                    <option value="{{ $lecturer->id }}" 
                        {{ old('lect_id', $module->lect_id ?? '') == $lecturer->id ? 'selected' : '' }}>
                        {{ $lecturer->name }} ({{ $lecturer->faculty }})
                    </option>
                @endforeach
            </select>
            @error('lect_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Module Code -->
        <div>
            <label for="module_code" class="block text-sm font-medium text-gray-700">Module Code *</label>
            <input type="text" name="module_code" id="module_code" 
                   value="{{ old('module_code', $module->module_code ?? '') }}" required
                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            @error('module_code')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Module Name -->
        <div class="sm:col-span-2">
            <label for="module_name" class="block text-sm font-medium text-gray-700">Module Name *</label>
            <input type="text" name="module_name" id="module_name" 
                   value="{{ old('module_name', $module->module_name ?? '') }}" required
                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            @error('module_name')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Faculty -->
        <div>
            <label for="faculty" class="block text-sm font-medium text-gray-700">Faculty *</label>
            <select name="faculty" id="faculty" required
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <option value="">Select Faculty</option>
                @foreach($faculties as $faculty)
                    <option value="{{ $faculty }}" 
                        {{ old('faculty', $module->faculty ?? '') == $faculty ? 'selected' : '' }}>
                        {{ $faculty }}
                    </option>
                @endforeach
            </select>
            @error('faculty')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Semester -->
        <div>
            <label for="semester" class="block text-sm font-medium text-gray-700">Semester *</label>
            <select name="semester" id="semester" required
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <option value="">Select Semester</option>
                <option value="Semester 1" {{ old('semester', $module->semester ?? '') == 'Semester 1' ? 'selected' : '' }}>Semester 1</option>
                <option value="Semester 2" {{ old('semester', $module->semester ?? '') == 'Semester 2' ? 'selected' : '' }}>Semester 2</option>
                <option value="Summer" {{ old('semester', $module->semester ?? '') == 'Summer' ? 'selected' : '' }}>Summer</option>
            </select>
            @error('semester')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Number of Assessments -->
        <div>
            <label for="num_assessments" class="block text-sm font-medium text-gray-700">Number of Assessments *</label>
            <input type="number" name="num_assessments" id="num_assessments" min="1" max="10"
                   value="{{ old('num_assessments', $module->num_assessments ?? '') }}" required
                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            @error('num_assessments')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex justify-end space-x-3">
        <a href="{{ route('admin.modules.index') }}" 
           class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
            Cancel
        </a>
        <button type="submit" 
                class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
            {{ isset($module) ? 'Update Module' : 'Create Module' }}
        </button>
    </div>
</form>