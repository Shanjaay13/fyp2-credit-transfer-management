@if($issues)
    <aside class="study-plan-review-issues">
        <h3>{{ $issueHeading }}</h3>
        <ul>
            @foreach($issues as $issue)
                <li>{{ $issue }}</li>
            @endforeach
        </ul>
    </aside>
@endif
