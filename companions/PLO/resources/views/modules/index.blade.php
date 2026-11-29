@extends('layouts.app')

@section('content')
    <div class="main-container">
        <div class="flex justify-between items-center mb-6 flex-wrap gap-4">
            <div>
                <h1 class="page-title">My Modules</h1>
				
				
				<a href="{{ asset('templates/marksheet-template.xlsx') }}"
                            class="text-purple-600 hover:text-purple-800 text-sm flex items-center">
                            <i class="fas fa-download mr-1"></i> Download Template
                        </a>
				
                <p class="page-subtitle">View and manage all your teaching modules</p>
				
                       
                  
            </div>

            <div class="flex items-center gap-3">
				
                <!-- Import Marksheet Form -->
                <form action="{{ url('marksheet/import') }}" method="POST" enctype="multipart/form-data" 
                      class="flex items-center gap-2">
                    @csrf
                    
                    <!-- Hidden File Input -->
                    <input type="file" 
                           name="file" 
                           id="file" 
                           accept=".xlsx,.xls" 
                           required
                           class="hidden"
                           onchange="fileSelected(event)">
                    
                    <!-- Single Dynamic Button -->
                    <button type="button" id="select-upload-btn" 
                            class="btn btn-primary flex items-center gap-2 px-4 py-2 text-sm"
                            onclick="handleButtonClick()">
                        <i class="fas fa-upload"></i> <span id="btn-text">Select File</span>
                    </button>

                    <!-- File name display -->
                    <span id="file-name" class="text-sm text-gray-600 italic"></span>
                </form>
				 

                <!-- Add Module Button -->
                <!--a href="{{ route('modules.create') }}" class="btn btn-primary px-4 py-2 text-sm">
                    <i class="fas fa-plus mr-1"></i> Add Module
                </a-->
				
            </div>
        </div>

        <div class="card">
            @if (session('error'))
                <div class="alert alert-danger flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    {{ session('error') }}
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="table" id="modules-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Module Code</th>
                            <th>Module Name</th>
                            <th>Semester</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($modules as $index => $module)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="font-semibold">{{ $module->module_code }}</td>
                                <td>{{ $module->module_name }}</td>
                                <td>{{ $module->semester->name ?? 'N/A' }}</td>
                                <td>
                                    <div class="flex space-x-2">
                                        <a href="{{ route('marks.show', $module->id) }}" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('assessments.create', $module->id) }}" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('modules.destroy', $module->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this module?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-gray-500">
                                    No modules found. <a href="{{ route('modules.create') }}" class="text-primary hover:underline">
                                        Create your first module
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let fileChosen = false;

        function handleButtonClick() {
            if (!fileChosen) {
                document.getElementById('file').click(); // Open file picker
            } else {
                document.getElementById('select-upload-btn').closest('form').submit(); // Submit form
            }
        }

        function fileSelected(event) {
            const fileInput = event.target;
            const fileNameDisplay = document.getElementById('file-name');
            const btnText = document.getElementById('btn-text');

            if (fileInput.files.length > 0) {
                fileChosen = true;
                fileNameDisplay.textContent = fileInput.files[0].name;
                btnText.textContent = "Upload";
            } else {
                fileChosen = false;
                fileNameDisplay.textContent = '';
                btnText.textContent = "Select File";
            }
        }
		
		
	
    </script>

@endsection
