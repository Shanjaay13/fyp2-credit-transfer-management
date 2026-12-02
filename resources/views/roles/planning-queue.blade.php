@extends('layouts.app')
@section('title', 'Personalised planning')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading">
        <h1>Personalised planning</h1>
        @if(auth()->user()->isDean())<a class="wf-button" href="{{ route('portal.planning.impact') }}">Estimate offering impact</a>@endif
    </header>
    <section class="wf-panel">
        <nav aria-label="Planning queue filters" class="study-plan-views">
            <a href="{{ route('portal.planning') }}" @if(!$reviewOnly) aria-current="page" @endif>All cases</a>
            <a href="{{ route('portal.planning', ['review' => 1]) }}" @if($reviewOnly) aria-current="page" @endif>Needs your review ({{ $reviewCount }})</a>
        </nav>
        @if($affected)<p>{{ $affected }} {{ Str::plural('published plan', $affected) }} {{ $affected === 1 ? 'needs' : 'need' }} review because planning inputs changed.</p>@endif
        <div class="wf-scroll">
            <table class="wf-table">
                <thead><tr><th scope="col">Student</th><th scope="col">Programme</th><th scope="col">Intake</th><th scope="col">Next action</th></tr></thead>
                <tbody>
                @forelse($cases as $item)
                    <tr @class(['planning-review-priority' => $item['priority'] !== null])>
                        <th scope="row"><a href="{{ $item['url'] }}">{{ $item['case']->name }}</a></th>
                        <td>{{ $item['case']->program_code }}</td>
                        <td>{{ $item['case']->intake }}</td>
                        <td>
                            @if($item['priority'] !== null)<strong>{{ $item['label'] }}</strong>
                            @else{{ $item['label'] }}@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ $reviewOnly ? 'No planning cases need your review.' : 'No planning cases in your scope.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $cases->links() }}
    </section>
</div>
@endsection
