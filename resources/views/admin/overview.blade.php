<link rel="stylesheet" href="{{asset('css/admin-workspace.css')}}?v=20261125c">
<section class="admin-home" aria-labelledby="admin-home-title">
<header class="admin-home-heading"><p class="workspace-eyebrow">System Administrator</p><h1 id="admin-home-title">Credit transfer overview</h1><p>Review applications, follow academic decisions and complete verified cases.</p></header>
<dl class="admin-home-totals"><div><dt>Applications in progress</dt><dd>{{$adminOverview['open']}}</dd></div><div><dt>Not yet handed over</dt><dd>{{$adminOverview['unassigned']}}</dd></div><div><dt>Completed cases</dt><dd>{{$adminOverview['completed']}}</dd></div></dl>
<section class="admin-case-queue" aria-labelledby="admin-queue-title"><header><div><h2 id="admin-queue-title">Current applications</h2><p>Most recently received cases. Open a case to check its evidence and next action.</p></div><a class="workspace-button" href="{{route('applications.index')}}">View all applications →</a></header>
@forelse($adminOverview['cases'] as $case)<a class="admin-queue-row" href="{{route('applications.index',['case'=>$case->id])}}"><div><strong>{{$case->name}}</strong><span>{{$case->reference}} · {{$case->program_code}}</span></div><span>{{$case->assigned_at?'Released to academic reviewer':'Administrative review'}}</span><span class="admin-queue-open">Open case →</span></a>@empty<p class="admin-queue-empty">No applications are currently in progress.</p>@endforelse
</section>
<p class="admin-home-note">Academic recommendations and formal credit awards are recorded under <a href="{{route('academic.index')}}">Academic decisions</a>. Course configuration and operational tools are in the expandable sidebar groups.</p>
</section>
