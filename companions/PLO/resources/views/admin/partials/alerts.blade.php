@if(session('success'))
<div class="mb-4 p-4 bg-green-100 border-l-4 border-green-500 text-green-700 rounded">
    <div class="flex items-center">
        <div class="flex-shrink-0">
            <i class="fas fa-check-circle h-5 w-5 text-green-500"></i>
        </div>
        <div class="ml-3">
            <p class="text-sm font-medium">{{ session('success') }}</p>
        </div>
        <div class="ml-auto pl-3">
            <button type="button" class="text-green-500 hover:text-green-700 focus:outline-none" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>
@endif

@if(session('error'))
<div class="mb-4 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 rounded">
    <div class="flex items-center">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-circle h-5 w-5 text-red-500"></i>
        </div>
        <div class="ml-3">
            <p class="text-sm font-medium">{{ session('error') }}</p>
        </div>
        <div class="ml-auto pl-3">
            <button type="button" class="text-red-500 hover:text-red-700 focus:outline-none" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>
@endif

@if($errors->any())
<div class="mb-4 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 rounded">
    <div class="flex items-center">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-circle h-5 w-5 text-red-500"></i>
        </div>
        <div class="ml-3">
            <h3 class="text-sm font-medium">There were {{ $errors->count() }} errors with your submission</h3>
            <div class="mt-2 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="ml-auto pl-3">
            <button type="button" class="text-red-500 hover:text-red-700 focus:outline-none" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>
@endif