<p class="ar-result-count">{{$applications->total()}} {{Str::plural('case',$applications->total())}}</p>
<div class="ar-case-list">
@if($applications->isNotEmpty())<div class="ar-list-head" aria-hidden="true"><span>Applicant / reference</span><span>Programme</span><span>Intake</span><span>Status</span><span>Next action by</span><span></span></div>@endif
<ul class="ar-list-items">@forelse($applications as $a)@php($progress=$a->progress())
<li><a class="ar-list-row" href="{{route('admin.application-review',$a)}}" data-case-open="{{$a->id}}">
<div class="ar-list-identity"><strong>{{$a->name}}</strong><span>{{$a->student_id?:'Student ID pending'}} · {{$a->reference}}</span></div>
<div><span class="ar-cell-label">Programme</span>{{$a->program_code}}</div>
<div><span class="ar-cell-label">Intake</span>{{$a->intake}}</div>
<div><span class="ar-cell-label">Status</span><span class="wf-badge {{$a->status==='enrolled'?'wf-good':'wf-warning'}}">{{$a->status==='enrolled'?'Completed':($a->handoffIsCurrent()?'Academic review':'Pending review')}}</span></div>
<div class="ar-list-actor"><span class="ar-cell-label">Next action by</span>{{$progress['next']['actor']}}</div>
<span class="ar-list-open">Open review <span aria-hidden="true">→</span></span>
</a></li>
@empty<li class="ar-empty" role="status">@if(request()->filled('q'))<p class="ar-no-record">{{$hasRecord?'No matching cases in this status. Select All cases to find the record.':'No such record was found in the system.'}}</p>@else<p>No cases need attention in this view.</p>@endif</li>@endforelse</ul>
</div>
@include('messages.pagination',['pages'=>$applications,'label'=>'Application pages','previous'=>'Previous','next'=>'Next'])
