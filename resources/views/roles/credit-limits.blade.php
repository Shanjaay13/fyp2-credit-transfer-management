@extends('layouts.app')
@section('title', 'Term credit limits')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Term credit limits</h1></header>
    <form class="wf-panel rotation-form" method="POST" action="{{ route('portal.admin.credit-limits') }}">
        @csrf
        <div class="vertical-form-fields">
            <label>University-wide limit
                <input type="number" name="default_limit" min="1" max="60" value="{{ old('default_limit', $settings['default_limit']) }}">
                <small>Enter the maximum credits per teaching term. Leave blank to set limits only for selected programme types.</small>
                @error('default_limit') <span class="form-error">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="wf-actions"><button class="wf-button wf-primary" name="scope" value="all">Apply the same limit to all programmes</button></div>
        <h2>Limits by programme type</h2>
        <p>A type limit takes priority over the university-wide limit. Leave a type blank to use the university-wide limit, when set.</p>
        @error('type_limits') <p class="form-error">{{ $message }}</p> @enderror
        <div class="vertical-form-fields">
            @forelse($types as $id => $type)
                <label>{{ $type }}
                    <input type="number" name="type_limits[{{ $id }}]" min="1" max="60" value="{{ old('type_limits.'.$id, $settings['type_limits'][mb_strtolower($type)] ?? '') }}">
                    @error('type_limits.'.$id) <span class="form-error">{{ $message }}</span> @enderror
                </label>
            @empty
                <p>Programme types appear here as programmes are added.</p>
            @endforelse
        </div>
        <div class="wf-actions"><button class="wf-button" name="scope" value="by_type">Save limits by programme type</button></div>
    </form>
</div>
@endsection
