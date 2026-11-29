<!-- Mobile sidebar -->
<div x-data="{ sidebarOpen: false }" class="lg:hidden">
    <div x-show="sidebarOpen" class="fixed inset-0 z-40 flex">
        <div x-show="sidebarOpen" @click="sidebarOpen = false" 
             class="fixed inset-0 bg-gray-600 bg-opacity-75"></div>
        
        <div x-show="sidebarOpen" class="relative flex flex-col flex-1 w-full max-w-xs bg-white">
            <div class="absolute top-0 right-0 pt-2 -mr-12">
                <button @click="sidebarOpen = false" 
                        class="flex items-center justify-center w-10 h-10 ml-1 rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                    <span class="sr-only">Close sidebar</span>
                    <i class="fas fa-times text-white"></i>
                </button>
            </div>
            
            <div class="flex-1 h-0 pt-5 pb-4 overflow-y-auto">
                @include('admin.layouts.sidebar-content')
            </div>
        </div>
    </div>
</div>

<!-- Desktop sidebar -->
<div class="hidden lg:flex lg:flex-shrink-0">
    <div class="flex flex-col w-64 fixed h-full">
        <div class="flex-1 flex flex-col pt-5 pb-4 overflow-y-auto bg-white border-r border-gray-200">
            @include('admin.layouts.sidebar-content')
        </div>
    </div>
</div>

<!-- Mobile sidebar button -->
<div class="sticky top-0 z-10 lg:hidden pl-1 pt-1 sm:pl-3 sm:pt-3 bg-white">
    <button @click="sidebarOpen = true" 
            class="-ml-0.5 -mt-0.5 h-12 w-12 inline-flex items-center justify-center rounded-md text-gray-500 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
        <span class="sr-only">Open sidebar</span>
        <i class="fas fa-bars"></i>
    </button>
</div>