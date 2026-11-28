@php
    $n = strtolower($cls ?? '');
    $borderLeftColor = '#98A2B3';
    if (str_contains($n, 'core')) $borderLeftColor = '#2563EB';
    elseif (str_contains($n, 'discipline')) $borderLeftColor = '#7C3AED';
    elseif (str_contains($n, 'elective')) $borderLeftColor = '#0F766E';
    elseif (str_contains($n, 'industry')) $borderLeftColor = '#B54708';

    $isRetk = !empty($isRetake);
    if ($isRetk) {
        $borderLeftColor = 'var(--red-700)';
    }

    $isPreUnmet = isset($prereqMet) && !$prereqMet;
    if ($isPreUnmet) {
        $borderLeftColor = '#dc2626';
    }

    $badgeClass = 'badge-neutral';
    $statusText = $grade ?? 'Planned';
    if ($isRetk || $statusText === 'Retaken') {
        $badgeClass = 'badge-rejected';
        $statusText = 'RETAKE';
    } elseif ($statusText === 'EX' || str_contains($statusText, 'A') || str_contains($statusText, 'B') || str_contains($statusText, 'C')) {
        $badgeClass = 'badge-approved';
    } elseif ($statusText === 'Enrolled') {
        $badgeClass = 'badge-core';
    } elseif ($statusText === 'Pending') {
        $badgeClass = 'badge-pending';
    }
@endphp
<button type="button" 
        class="matrix-mod-btn {{ $isRetk ? 'is-retake' : '' }} {{ $isPreUnmet ? 'is-prereq-unmet' : '' }}" 
        style="border-left-color: {{ $borderLeftColor }}; @if($isPreUnmet) background-color: #fef2f2; border: 1.5px solid #f87171; @endif padding: 10px 12px;"
        onclick="openModuleDrawer('{{ $code }}', '{{ addslashes($name) }}', {{ $cr }}, '{{ $cls }}', '{{ $statusText }}', '{{ $pre }}', {{ $isRetk ? 'true' : 'false' }})"
        aria-label="Open {{ $code }} {{ $name }} details">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; margin-bottom: 4px;">
        <span class="mono-text" style="font-size: 11px; font-weight: 700; color: {{ $isPreUnmet ? '#b91c1c' : 'var(--ink-900)' }};">{{ $code }}</span>
        <div style="display: flex; align-items: center; gap: 4px;">
            <span class="mono-text tabular-nums" style="font-size: 10px; font-weight: 700; color: var(--ink-500); background: var(--surface-2); border: 1px solid var(--border); padding: 1px 5px; border-radius: 4px;">{{ $cr }} Cr</span>
            <span class="badge-ds {{ $badgeClass }}" style="height: 18px; font-size: 9.5px; padding: 0 6px;">{{ $statusText }}</span>
        </div>
    </div>
    <div style="font-size: 12.5px; font-weight: 600; color: {{ $isPreUnmet ? '#991b1b' : 'var(--ink-900)' }}; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 4px;">
        {{ $name }}
    </div>
    @if($isPreUnmet)
        <div style="font-size: 10.5px; color: #dc2626; font-weight: 700; margin-top: 2px; display: flex; align-items: center; gap: 3px;">
            <span class="material-symbols-outlined" style="font-size: 13px;">warning</span>
            <span>Pre Unmet: {{ $pre ?: 'Required' }}</span>
        </div>
    @elseif($pre)
        <div style="font-size: 10.5px; color: var(--blue-700); font-weight: 600; margin-top: 2px;">
            Pre: {{ $pre }}
        </div>
    @endif
    @if($isRetk)
        <div style="font-size: 10.5px; color: var(--red-700); font-weight: 700; margin-top: 2px;">
            Requires Retake
        </div>
    @endif
</button>
