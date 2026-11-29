<div class="flex">
    <nav class="bg-white shadow-md fixed h-full w-64 flex flex-col">
        <!-- Logo and Title -->
        <div class="p-4 border-b border-gray-200">
            <a href="{{ route('lecturer.dashboard') }}" class="flex items-center">
                <x-application-logo class="h-10 w-auto text-primary" />
                <span class="ml-2 text-xl font-bold text-gray-800">Lecturer Portal</span>
            </a>
        </div>

        <a href="{{ config('services.academic_hub.url') }}" style="display:block;margin:12px 16px;padding:12px;border:1px solid #e2e8f0;border-radius:8px;color:#9a522b;font:600 13px system-ui">← Academic Hub</a>
        <!-- Main Navigation Links -->
        <div class="flex-1 overflow-y-auto py-4">
            <div class="space-y-1 px-4">
                <a href="{{ route('modules.index') }}"
                    class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition-colors
                {{ request()->routeIs('modules.index') ? 'bg-primary-100 text-primary' : 'text-gray-600 hover:bg-gray-100 hover:text-primary' }}">
                    <i class="fas fa-book mr-3"></i>
                    My Modules
                </a>
				<a href="{{ route('students.index') }}"
                    class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition-colors
                {{ request()->routeIs('students.index') ? 'bg-primary-100 text-primary' : 'text-gray-600 hover:bg-gray-100 hover:text-primary' }}">
                    <i class="fas fa-book mr-3"></i>
                    Search Student 
                </a>
                <!--a href="{{ route('modules.create') }}"
                    class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition-colors
                {{ request()->routeIs('modules.create') ? 'bg-primary-100 text-primary' : 'text-gray-600 hover:bg-gray-100 hover:text-primary' }}">
                    <i class="fas fa-plus-circle mr-3"></i>
                    Create Module
                </a-->
				
                <a href="{{ route('achievement.index') }}"
                    class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition-colors
                {{ request()->routeIs('achievement.index') ? 'bg-primary-100 text-primary' : 'text-gray-600 hover:bg-gray-100 hover:text-primary' }}">
                    <i class="fas fa-trophy mr-3"></i>
                    Achievement
                </a>
            </div>
        </div>

        <!-- User Info and Logout -->
        <div class="p-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center text-primary">
                        {{ strtoupper(substr(Auth::guard('lecturer')->user()->name, 0, 1)) }}
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-gray-800">{{ Auth::guard('lecturer')->user()->name }}</p>
                        <p class="text-xs text-gray-500">{{ Auth::guard('lecturer')->user()->email }}</p>
                    </div>
                </div>
                <form method="GET" action="{{ route('lecturer.logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-500 hover:text-primary">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            </div>
        </div>
    </nav>
</div>
