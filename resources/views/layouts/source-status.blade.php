@php
    $fresh = $ploSourceStatus['fresh'];
    $label = match (true) {
        ! $ploSourceStatus['configured'] => 'Setup needed',
        $fresh && $ploSourceStatus['status'] === 'partial' => 'Mapping needed',
        $fresh => 'Verified',
        filled($ploSourceStatus['last_verified']) => 'Check needed',
        default => 'Unavailable',
    };
@endphp
<details class="sidebar-plo-status">
    <summary>
        <span class="sidebar-plo-dot{{ $label === 'Verified' ? ' is-verified' : '' }}" aria-hidden="true"></span>
        <span>PLO · {{ $label }}</span>
    </summary>
    <div class="sidebar-plo-details">
        <p><strong>Last successful check</strong><br>{{ $ploSourceStatus['last_verified'] ?? 'None recorded' }}</p>
        <p>Academic results come from the configured PLO assessment source.</p>
        @if (! $fresh)
            <p>Results may be unavailable or out of date until the next successful source check.</p>
        @endif
        @if (auth()->user()?->portalRole() === 'admin' && $ploSourceStatus['configured'])
            <form method="post" action="{{ route('portal.admin.plo.check') }}">
                @csrf
                <button class="sidebar-plo-check" type="submit">Check PLO results</button>
            </form>
        @endif
        @if ($ploSourceStatus['unverified_count'])
            <p>{{ $ploSourceStatus['unverified_count'] }} unverified result records are excluded from academic totals.</p>
        @endif
    </div>
</details>
