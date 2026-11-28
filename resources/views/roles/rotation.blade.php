@extends('layouts.app')
@section('title', 'Admission intake rotation')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Admission intake rotation</h1></header>
    <form class="wf-panel rotation-form" method="POST">
        @csrf
        <p>Choose a confirmed January, May or September intake and its group. The system alternates A and B with each intake. For example, if January 2027 is A, May is B, September is A and January 2028 is B.</p>
        <p>The rotation assigns groups when new cases are saved or when an officer moves a provisional case to a different intake. Existing cases keep their saved group.</p>
        <div class="vertical-form-fields">
            <label>
                Reference intake
                <input type="month" name="reference_term" value="{{ old('reference_term', $rotation?->reference_term) }}" required>
                @error('reference_term') <span class="form-error">{{ $message }}</span> @enderror
            </label>
            <label>
                Reference group
                <select name="reference_group">
                    @foreach(['A', 'B'] as $group)
                        <option @selected(old('reference_group', $rotation?->reference_group) === $group)>{{ $group }}</option>
                    @endforeach
                </select>
                @error('reference_group') <span class="form-error">{{ $message }}</span> @enderror
            </label>
        </div>
        <button type="submit" class="wf-button wf-primary">Save rotation</button>
    </form>
</div>
@endsection
