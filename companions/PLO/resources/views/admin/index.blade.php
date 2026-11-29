@extends('admin.layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg shadow-md p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-white">Welcome back, {{ Auth::guard('admin')->user()->name }}!</h2>
                    <p class="mt-1 text-blue-100">Here's what's happening with your system today.</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        {{ now()->format('l, F j, Y') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <!-- Lecturers Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                            <i class="fas fa-chalkboard-teacher text-white text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Lecturers</dt>
                                <dd class="flex items-baseline">
                                    <div class="text-2xl font-semibold text-gray-900">{{ $stats['lecturers'] }}</div>
                                    
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('admin.lecturers.index') }}"
                            class="text-sm font-medium text-blue-600 hover:text-blue-500">
                            View all lecturers <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Modules Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                            <i class="fas fa-book text-white text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Modules</dt>
                                <dd class="flex items-baseline">
                                    <div class="text-2xl font-semibold text-gray-900">{{ $stats['modules'] }}</div>
                                    
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('admin.modules.index') }}"
                            class="text-sm font-medium text-green-600 hover:text-green-500">
                            View all modules <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Students Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-purple-500 rounded-md p-3">
                            <i class="fas fa-users text-white text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Students</dt>
                                <dd class="flex items-baseline">
                                    <div class="text-2xl font-semibold text-gray-900">{{ $stats['students'] }}</div>
                                    
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="{{ route('admin.students.index') }}"
                            class="text-sm font-medium text-purple-600 hover:text-purple-500">
                            View all students <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Assessments Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                            <i class="fas fa-clipboard-check text-white text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Assessments</dt>
                                <dd class="flex items-baseline">
                                    <div class="text-2xl font-semibold text-gray-900">{{ $stats['assessments'] }}</div>
                                    <div class="ml-2 flex items-baseline text-sm font-semibold text-red-600">
                                        <i class="fas fa-arrow-down text-xs"></i>
                                        <span class="sr-only">Decreased by</span>
                                        3% from last semester
                                    </div>
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="#" class="text-sm font-medium text-yellow-600 hover:text-yellow-500">
                            View assessment reports <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions and System Status -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Quick Actions -->
            <div class="lg:col-span-3">
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">Quick Actions</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-4">
                            <!-- Add Lecturer -->
                            <a href="{{ route('admin.lecturers.create') }}"
                                class="relative rounded-lg border border-gray-300 bg-white px-6 py-5 shadow-sm flex items-center space-x-3 hover:border-blue-500 focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                <div class="flex-shrink-0 bg-blue-500 rounded-md p-2 text-white">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">Add Lecturer</p>
                                    <p class="text-sm text-gray-500 truncate">Create new lecturer account</p>
                                </div>
                            </a>

                            <!-- Create Module -->
                            <a href="{{ route('admin.modules.create') }}"
                                class="relative rounded-lg border border-gray-300 bg-white px-6 py-5 shadow-sm flex items-center space-x-3 hover:border-green-500 focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-green-500">
                                <div class="flex-shrink-0 bg-green-500 rounded-md p-2 text-white">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">Create Module</p>
                                    <p class="text-sm text-gray-500 truncate">Set up new course module</p>
                                </div>
                            </a>

                            <!-- Register Student -->
                            <a href="{{ route('admin.students.create') }}"
                                class="relative rounded-lg border border-gray-300 bg-white px-6 py-5 shadow-sm flex items-center space-x-3 hover:border-purple-500 focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-purple-500">
                                <div class="flex-shrink-0 bg-purple-500 rounded-md p-2 text-white">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">Register Student</p>
                                    <p class="text-sm text-gray-500 truncate">Add new student record</p>
                                </div>
                            </a>

                            <!-- Define PLO -->
                            <a href="{{ route('admin.plos.create') }}"
                                class="relative rounded-lg border border-gray-300 bg-white px-6 py-5 shadow-sm flex items-center space-x-3 hover:border-yellow-500 focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-yellow-500">
                                <div class="flex-shrink-0 bg-yellow-500 rounded-md p-2 text-white">
                                    <i class="fas fa-list-ol"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">Define PLO</p>
                                    <p class="text-sm text-gray-500 truncate">Create program learning outcome</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- System Status -->
                <div class="mt-6 bg-white shadow rounded-lg overflow-hidden">
                    <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">System Status</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm font-medium text-gray-700">Storage</span>
                                    <span class="text-sm font-medium text-gray-700">45% used</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: 45%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm font-medium text-gray-700">Database</span>
                                    <span class="text-sm font-medium text-gray-700">Healthy</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-green-500 h-2.5 rounded-full" style="width: 100%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm font-medium text-gray-700">Active Users</span>
                                    <span class="text-sm font-medium text-gray-700">12 online</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-purple-500 h-2.5 rounded-full" style="width: 30%"></div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 text-center">
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <i class="fas fa-check-circle mr-1"></i>
                                All systems operational
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Dashboard specific scripts can go here
        document.addEventListener('DOMContentLoaded', function() {
            // You can add any dashboard-specific JavaScript here
            console.log('Dashboard loaded');
        });
    </script>
@endpush
