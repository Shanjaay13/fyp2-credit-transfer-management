@extends('admin.layouts.app')

@section('title', 'Course Learning Outcomes')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">Course Learning Outcomes (CLOs)</h1>
                <p class="mt-2 text-sm text-gray-700">A list of all course learning outcomes in the system.</p>
            </div>
            <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
                <a href="{{ route('admin.clos.create') }}"
                    class="inline-flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
                    <i class="fas fa-plus mr-2"></i>
                    Add CLO
                </a>
            </div>
        </div>

        {{-- Filter and Search --}}
        <form method="GET" action="{{ route('admin.clos.index') }}"
            class="mt-4 mb-6 flex flex-col sm:flex-row flex-wrap items-end gap-4">
            {{-- Search Input --}}
            <div class="w-full sm:w-1/3">
                <label for="search" class="block text-sm font-medium text-gray-700">Search</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring focus:border-indigo-300"
                    placeholder="Search CLOs...">
            </div>

            {{-- Module Filter --}}
            <div class="w-full sm:w-1/4">
                <label for="module" class="block text-sm font-medium text-gray-700">Module</label>
                <select name="module" id="module"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring focus:border-blue-300">
                    <option value="">All Modules</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}" {{ request('module') == $module->id ? 'selected' : '' }}>
                            {{ $module->module_code }} - {{ $module->module_name }}
                            @if ($module->semester)
                                ({{ $module->semester->name }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Submit Button --}}
            <div class="w-full sm:w-auto">
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition">
                    Filter
                </button>
                @if (request()->has('search') || request()->has('module_id'))
                    <a href="{{ route('admin.clos.index') }}"
                        class="ml-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="mt-8 flex flex-col">
            <div class="-my-2 -mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle md:px-6 lg:px-8">
                    <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Module</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        CLO Number</th>
                                    <!--th scope="col"
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Description</th-->
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Created</th>
                                    <th scope="col" class="relative px-6 py-3"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($clos as $clo)
                                    <tr>
                                        <td class="px-4 py-2">
                                            {{ $clo->module->module_code ?? '-' }} -
                                            {{ $clo->module->module_name ?? '-' }}
                                            @if ($clo->module && $clo->module->semester)
                                                ({{ $clo->module->semester->name }})
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            CLO {{ $clo->clo_number }}
                                        </td>
                                        <!--td class="px-6 py-4 text-sm text-gray-500">
                                                <div class="max-w-xs truncate">
                                                    {{ Str::limit($clo->clo_desc, 80) }}
                                                </div>
                                            </td-->
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ optional($clo->created_at)->format('M j, Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <a href="{{ route('admin.clos.edit', $clo->id) }}"
                                                    class="text-indigo-600 hover:text-indigo-900">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('admin.clos.destroy', $clo->id) }}" method="POST"
                                                    class="inline confirm-submit">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No CLOs found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if ($clos->hasPages())
            <div class="mt-6">
                {{ $clos->links() }}
            </div>
        @endif
    </div>
@endsection
