@extends('layouts.app')
@section('title','Application review')
@section('content')<link rel="stylesheet" href="{{asset('css/workflows.css')}}"><link rel="stylesheet" href="{{asset('css/admin-workspace.css')}}?v=20261125d"><div class="workflow"><p><a class="wf-button" href="{{route('applications.index')}}">Back to applications</a></p>@include('admin.applications.review')</div><script src="{{asset('js/admin-applications.js')}}?v=20261125d" defer></script>@endsection
