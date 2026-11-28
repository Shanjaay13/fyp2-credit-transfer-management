<div class="sidebar-section-label">Credit transfer</div>
@foreach([
 ['Overview','dashboard','admin.dashboard',['view'=>'overview'],Route::is('admin.dashboard')&&request('view','overview')==='overview'],
 ['Applications','folder_open','applications.index',[],Route::is('applications.*','admin.application-review*')],
 ['Academic decisions','policy','academic.index',[],Route::is('academic.*')],
 ['Student records','school','admin.dashboard',['view'=>'students','tab'=>'profiles'],Route::is('admin.dashboard')&&in_array(request('view'),['students','roster','transfer'])]
] as [$label,$icon,$destination,$parameters,$active])<a class="nav-link {{$active?'active':''}}" href="{{route($destination,$parameters)}}" @if($active) aria-current="page" @endif><span class="material-symbols-outlined" aria-hidden="true">{{$icon}}</span><span>{{$label}}</span></a>@endforeach
<details class="admin-nav-group" @if(Route::is('curricula.*')||(Route::is('admin.dashboard')&&in_array(request('view'),['staff','curriculum']))) open @endif><summary>Academic setup</summary>
<a class="nav-link {{request('view')==='staff'?'active':''}}" href="{{route('admin.dashboard',['view'=>'staff'])}}"><span class="material-symbols-outlined" aria-hidden="true">badge</span><span>Staff & roles</span></a>
<a class="nav-link {{Route::is('curricula.*')||request('view')==='curriculum'?'active':''}}" href="{{route('admin.dashboard',['view'=>'curriculum'])}}"><span class="material-symbols-outlined" aria-hidden="true">menu_book</span><span>Courses & modules</span></a>
</details>
<details class="admin-nav-group" @if(Route::is('operations.*','admin.database-viewer')||(Route::is('admin.dashboard')&&in_array(request('view'),['compliance','logs','database','regulations']))) open @endif><summary>System tools</summary>
@foreach([['Audit trail','history','admin.dashboard',['view'=>'compliance','tab'=>'audit']],['University rules & PLO','verified_user','admin.dashboard',['view'=>'compliance','tab'=>'regs']],['Backups & health','monitor_heart','operations.index',[]],['Database inspector','database','admin.dashboard',['view'=>'compliance','tab'=>'db']]] as [$label,$icon,$destination,$parameters])<a class="nav-link {{(Route::is($destination)&&($destination!=='admin.dashboard'||(request('view')==='compliance'&&request('tab','regs')===$parameters['tab'])))?'active':''}}" href="{{route($destination,$parameters)}}"><span class="material-symbols-outlined" aria-hidden="true">{{$icon}}</span><span>{{$label}}</span></a>@endforeach
</details>
<div class="sidebar-section-label">Support & account</div>
@foreach([['Messages','forum','messages.index'],['Help & User Guide','help_outline','help'],['Account Security','lock','security.index']] as [$label,$icon,$destination])<a class="nav-link {{Route::is($destination)?'active':''}}" href="{{route($destination)}}"><span class="material-symbols-outlined" aria-hidden="true">{{$icon}}</span><span>{{$label}}</span></a>@endforeach
<a class="nav-link" href="#" onclick="event.preventDefault();document.getElementById('logout-form').submit();"><span class="material-symbols-outlined" aria-hidden="true">logout</span><span>Sign Out</span></a>
