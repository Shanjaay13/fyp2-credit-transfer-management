@extends('admin.layouts.app')

@section('title', 'Semesters')

@section('content')
    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-xl font-semibold text-gray-900">Semesters</h1>
                <p class="mt-2 text-sm text-gray-700">Manage university semesters.</p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <a href="{{ route('admin.semesters.create') }}"
                    class="block rounded-md bg-indigo-600 px-3 py-2 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    <i class="fas fa-plus mr-2"></i>
                    Add Semester
                </a>
            </div>
        </div>

        <div class="mt-8 flow-root">
            <div class="-my-2 -mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">No.</th>
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">Semester</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($semesters as $index => $semester)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-500">{{ $index + 1 }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-900">{{ $semester->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-sm font-medium">
                                            <a href="{{ route('admin.semesters.edit', $semester->id) }}"
                                                class="text-indigo-600 hover:text-indigo-900">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('admin.semesters.destroy', $semester->id) }}" method="POST"
                                                class="inline confirm-submit">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
