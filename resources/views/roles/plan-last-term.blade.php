@php
    $finish = $termProposal['finish'] ?? null;
    $lastModules = $finish ? collect($termProposal['allocations'] ?? [])->where('term', $finish) : collect();
@endphp
@if($lastModules->isNotEmpty())
    <p><strong>Modules scheduled for the last teaching term ({{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $finish)->format('F Y') }})</strong></p>
    <ul class="study-plan-last-modules">
        @foreach($lastModules as $module)
            <li>{{ $module['code'] }} · {{ $module['name'] ?? $module['code'] }}</li>
        @endforeach
    </ul>
@endif
