@extends('layouts.app')
@section('title','Curriculum and Semester Offerings')
@section('content')
<link rel="stylesheet" href="{{ asset('css/workflows.css') }}">
<div class="workflow"><header class="wf-heading"><div class="wf-eyebrow">CURRICULUM</div><h1>Curriculum &amp; semester offerings</h1><p>Import a course's module list, confirm its intake tracks and offering dates, then make it available for personalised planning.</p></header>
@include('workflows.errors')
<div class="wf-actions"><a class="wf-button" href="{{ route('portal.blank-templates', 'intake-curriculum') }}">Download blank intake curriculum (Excel)</a></div>
<form class="wf-panel" action="{{ route('curricula.store') }}" method="POST" enctype="multipart/form-data">@csrf<h2>Import a curriculum template</h2><p class="wf-meta">XLSX reads every worksheet, including merged date headers. CSV and searchable table PDFs are supported. No academic catalogue is changed until you confirm the preview.</p><label>Module list and semester offerings<input type="file" name="file" required accept=".xlsx,.csv,.pdf,.txt"></label><p class="wf-meta">Maximum 10 MB. Use the original XLSX where possible. Scanned PDFs need searchable text. A module is offered only where its date column contains an offering/cohort entry.</p><button class="wf-button wf-primary">Extract and review intake tracks</button></form>
@foreach($imports as $import)<article class="wf-panel"><span class="wf-badge">{{ ucfirst($import->status) }}</span><h2 style="margin-top:16px">{{ $import->original_name }}</h2><p class="wf-meta">Version/import #{{ $import->id }} · {{ $import->created_at->format('d M Y H:i') }} · {{ count($import->extracted['tracks']) }} detected sheets/tracks</p><a class="wf-button" href="{{ route('curricula.show',$import) }}">{{ $import->status==='draft'?'Review extraction':'View confirmed curriculum' }}</a></article>@endforeach
@include('messages.pagination',['pages'=>$imports,'label'=>'Curriculum imports','previous'=>'Previous','next'=>'Next'])</div>
@endsection
