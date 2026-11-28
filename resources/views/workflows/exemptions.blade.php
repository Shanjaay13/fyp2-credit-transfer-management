@extends('layouts.app')
@section('title','Exemption Assessment')
@section('content')
<link rel="stylesheet" href="{{ asset('css/workflows.css') }}">
<div class="workflow"><header class="wf-heading"><div class="wf-eyebrow">CREDIT TRANSFER</div><h1>Exemption assessment</h1><p class="wf-meta">Review assigned credit-transfer evidence, select the approved intake track and map previous modules and grades to the programme curriculum.</p></header>
@include('workflows.errors')
@foreach($applications as $application)<article class="wf-panel"><h2>{{ $application->name }}</h2><p class="wf-meta">{{ $application->student_id ?: 'Student ID pending' }} · {{ $application->program_code }} · {{ $application->intake }}</p><p>Previous institution: {{ $application->source_institution ?: 'Not recorded' }}</p><div class="wf-actions"><a class="wf-button wf-primary" href="{{ route('exemptions.show',$application) }}">Open exemption assessment</a></div></article>@endforeach
@if($applications->isEmpty())<section class="wf-panel"><p>No credit-transfer cases are currently assigned to you. The consultant releases completed and paid cases for assessment.</p></section>@endif
@include('messages.pagination',['pages'=>$applications,'label'=>'Assigned assessment pages','previous'=>'Previous','next'=>'Next'])
</div>@endsection
