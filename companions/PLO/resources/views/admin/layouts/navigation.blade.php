<nav class="bg-blue-800 text-white shadow-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <!-- Left side - Logo and Links -->
            <div class="flex items-center space-x-8">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center">
                    <x-application-logo class="h-10 w-auto text-white" />
                    <span class="ml-2 text-xl font-bold">Admin Panel</span>
                </a>
                
                <div class="hidden md:flex space-x-4">
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-blue-900 text-white' : 'text-blue-200 hover:text-white' }}">
                        Dashboard
                    </a>
                </div>
            </div>

            <!-- Right side - User dropdown -->
            <div class="flex items-center">
                <div class="relative ml-3">
                    <div class="flex items-center space-x-4">
                        <span class="text-sm font-medium">
                            {{ Auth::guard('admin')->user()->name }}
                        </span>
                        <form method="GET" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="text-blue-200 hover:text-white text-sm font-medium">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile menu -->
    <div class="md:hidden bg-blue-700">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-blue-900 text-white' : 'text-blue-200 hover:text-white' }}">
                Dashboard
            </a>
        </div>
    </div>
</nav>