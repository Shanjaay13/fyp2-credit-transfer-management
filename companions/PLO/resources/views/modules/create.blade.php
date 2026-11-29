@extends('layouts.app')

@section('content')
    <div class="main-container justify-center">
        <a href="{{ route('modules.index') }}" class="back-btn">
            <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
        </a>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Add New Module</h2>
                    <p class="text-sm text-gray-500 mt-1">Fill in the module details to get started</p>
                </div>
            </div>

            @if (session('error_message'))
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    {{ session('error_message') }}
                </div>
            @endif

            <form action="{{ route('modules.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="form-group">
                        <label for="m_name" class="form-label">Module Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-font"></i></span>
                            <input id="m_name" name="m_name" type="text" class="form-control" required
                                value="{{ old('m_name') }}" placeholder="e.g. Advanced Web Development">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="m_code" class="form-label">Module Code</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                            <input id="m_code" name="m_code" type="text" class="form-control" required
                                value="{{ old('m_code') }}" placeholder="e.g. CS401">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="semester_id" class="form-label">Semester</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <select class="form-control" id="semester" name="semester_id" required>
                                <option value="" selected disabled>Select Semester</option>
                                @foreach ($semesters as $semester)
                                    <option value="{{ $semester->id }}"
                                        {{ old('semester_id') == $semester->id ? 'selected' : '' }}>
                                        {{ $semester->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="no_ass" class="form-label">Number of Assessments</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-tasks"></i></span>
                            <select class="form-control" id="no_ass" name="no_ass" required>
                                <option value="" selected disabled>(Including Finals)</option>
                                <option value="1" {{ old('no_ass') == '1' ? 'selected' : '' }}>1</option>
                                <option value="2" {{ old('no_ass') == '2' ? 'selected' : '' }}>2</option>
                                <option value="3" {{ old('no_ass') == '3' ? 'selected' : '' }}>3</option>
                                <option value="4" {{ old('no_ass') == '4' ? 'selected' : '' }}>4</option>
                                <option value="5" {{ old('no_ass') == '5' ? 'selected' : '' }}>5</option>
                            </select>
                        </div>
                    </div>
                </div>          
                <div class="mt-6 flex justify-end">
                    <button type="submit" class="btn btn-primary">
                        Next: Add Assessments <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
