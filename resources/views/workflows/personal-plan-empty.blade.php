@extends('layouts.app')
@section('title','Personalised Semester Plan')
@section('content')<link rel="stylesheet" href="{{ asset('css/workflows.css') }}"><div class="workflow"><section class="wf-panel"><h1>Personalised semester plan</h1><p>Your account has no linked credit-transfer application. You can view your current curriculum and results from Study Plan.</p><a class="wf-button" href="{{ route('student.dashboard',['view'=>'plan']) }}">Open study plan</a></section></div>@endsection
