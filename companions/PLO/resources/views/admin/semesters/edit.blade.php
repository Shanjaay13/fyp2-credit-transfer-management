@extends('admin.layouts.app')

@section('title', 'Edit Semester')

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8">
    <h1 class="text-xl font-semibold text-gray-900 mb-6">Edit Semester</h1>
    <form action="{{ route('admin.semesters.update', $semester->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Month --}}
        <div>
            <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
            <select name="month" id="month" 
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                @php
                    $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                    $currentMonth = substr($semester->name, 0, 3); // extract "Jan" from "Jan-25"
                @endphp
                @foreach($months as $m)
                    <option value="{{ $m }}" {{ $currentMonth == $m ? 'selected' : '' }}>{{ $m }}</option>
                @endforeach
            </select>
        </div>

        {{-- Year --}}
        <div>
            <label for="year" class="block text-sm font-medium text-gray-700">Year</label>
            <input type="text" name="year" id="year" 
                value="{{ old('year', '20' . substr($semester->name, 4, 2)) }}" 
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" 
                required>
        </div>

        <div>
            <button type="submit" class="inline-flex justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
                Update
            </button>
            <a href="{{ route('admin.semesters.index') }}" class="ml-4 text-sm text-gray-600 hover:text-gray-900">Cancel</a>
        </div>
    </form>
</div>
@endsection
