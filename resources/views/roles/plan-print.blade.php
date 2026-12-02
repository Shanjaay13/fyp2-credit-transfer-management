@extends('layouts.app')
@section('title', $printTitle)
@section('content')
@include('roles.start')
<div class="workflow role-workspace"><header class="wf-heading"><div><h1>{{ $application->name }} · Individual study plan</h1>
<p>{{ $application->reference }} · {{ $plan->published_at ? 'Published' : ucfirst($plan->status) }}</p>
<p>Expected completion {{ $plan->proposal['finish'] ?? 'Unresolved' }} {{ !empty($plan->proposal['provisional']) ? '· Provisional' : '' }}</p></div>
<button class="wf-button no-print" onclick="window.print()">Print or save PDF</button></header>
<section class="wf-panel">@include('roles.term-matrix', ['matrixProposal' => $plan->proposal, 'matrixName' => $application->name, 'matrixPlanType' => 'personal'])
@if($plan->proposal['unallocated'])<ul class="prerequisite-warning">@foreach($plan->proposal['unallocated'] as $row)<li>{{ $row['code'] }} · {{ $row['reason'] }}</li>@endforeach</ul>@endif</section></div>
@endsection
