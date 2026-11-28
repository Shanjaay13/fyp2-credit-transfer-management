@extends('layouts.app')
@section('title','Credit Transfer Applications')
@section('content')
<link rel="stylesheet" href="{{asset('css/workflows.css')}}"><link rel="stylesheet" href="{{asset('css/admin-workspace.css')}}?v=20261125g">
<div class="workflow admin-applications" data-application-workspace data-review-base="{{url('/admin/applications')}}">
<header class="wf-heading"><div class="wf-eyebrow">Credit transfer workspace</div><h1>Credit Transfer Applications</h1><p>Find a case, review its documents and move it to the next stage.</p></header>
@include('workflows.errors')
@include('admin.applications.new')
<form method="GET" action="{{route('applications.index')}}" class="ar-search" data-live-cases><label>Search name, ID or reference<input type="search" name="q" value="{{request('q')}}" maxlength="120" autocomplete="off" aria-controls="application-results"></label><label>Case status<select name="status">@foreach(['open'=>'Pending review & in progress','submitted'=>'Pending administration review','review'=>'Assigned for academic review','enrolled'=>'Completed','all'=>'All cases'] as $key=>$label)<option value="{{$key}}" @selected(request('status','open')===$key)>{{$label}}</option>@endforeach</select></label><button class="wf-button" type="submit">Search</button><a class="wf-button" href="{{route('applications.index')}}" data-clear-cases>Clear</a></form>
<div id="application-results" aria-live="polite">@include('admin.applications.cards')</div>
<dialog class="ar-dialog" data-case-dialog aria-labelledby="case-dialog-title"><div class="ar-dialog-top"><h2 id="case-dialog-title">Application review</h2><button type="button" class="wf-button" data-close-case aria-label="Close application review">Close <span aria-hidden="true">×</span></button></div><div data-case-content></div></dialog>
</div><script src="{{asset('js/application-identity.js')}}" defer></script><script src="{{asset('js/admin-applications.js')}}?v=20261125g" defer></script>
@endsection
