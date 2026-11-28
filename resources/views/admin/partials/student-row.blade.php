@php
    $cat = $st->student_type ?: ($st->specialStatus ? $st->specialStatus->name : 'Normal');
    $catLower = strtolower($cat);
    
    if (str_contains($catLower, 'credit')) {
        $catClass = 'credit';
        $rowCatClass = 'row-cat-credit';
        $catBadge = 'badge-ct';
        $catLabel = 'Credit Transfer';
        $catAccentColor = '#ea580c';
    } elseif (str_contains($catLower, 'international')) {
        $catClass = 'international';
        $rowCatClass = 'row-cat-international';
        $catBadge = 'badge-intl';
        $catLabel = 'International';
        $catAccentColor = '#7c3aed';
    } elseif (str_contains($catLower, 'exchange')) {
        $catClass = 'exchange';
        $rowCatClass = 'row-cat-exchange';
        $catBadge = 'badge-exchange';
        $catLabel = 'Exchange';
        $catAccentColor = '#0284c7';
    } elseif (str_contains($catLower, 'direct')) {
        $catClass = 'direct';
        $rowCatClass = 'row-cat-direct';
        $catBadge = 'badge-direct';
        $catLabel = 'Direct Entry';
        $catAccentColor = '#0d9488';
    } else {
        $catClass = 'normal';
        $rowCatClass = 'row-cat-normal';
        $catBadge = 'badge-normal';
        $catLabel = 'Normal';
        $catAccentColor = '#16a34a';
    }

    $isApproved = ($st->credit_transfer_status === 'approved' || $st->isSpecialStatusApproved());
    if ($isApproved) {
        $statusWord = 'Approved';
        $statusColor = 'var(--green-700)';
    } elseif ($st->isSpecialStatusPending()) {
        $statusWord = 'Provisional';
        $statusColor = 'var(--amber-700)';
    } elseif ($st->credit_transfer_status === 'rejected') {
        $statusWord = 'Rejected';
        $statusColor = 'var(--red-700)';
    } else {
        $statusWord = 'Active';
        $statusColor = 'var(--green-700)';
    }
@endphp
<tr class="admin-student-row {{ $rowCatClass }}" id="student-row-{{ $st->id }}" 
    data-name="{{ strtolower($st->name) }}"
    data-id="{{ strtolower($st->student_id) }}"
    data-email="{{ strtolower($st->email) }}"
    data-cat="{{ $catClass }}"
    data-status="{{ strtolower($statusWord) }}">
    <!-- 1. ID -->
    <td class="mono-text" style="font-weight: 600; color: var(--ink-900); white-space: nowrap;">
        <div style="display: inline-flex; align-items: center; gap: 6px;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ $catAccentColor }}; flex-shrink: 0;" title="{{ $catLabel }} Category"></span>
            <code>{{ $st->student_id }}</code>
        </div>
    </td>

    <!-- 2. Name & Email -->
    <td style="min-width: 190px; white-space: nowrap;">
        <div>
            <div class="person-name" style="font-weight: 600; color: var(--ink-900); white-space: nowrap;">{{ $st->name }}</div>
            <div class="person-id mono-text" style="font-size: 11.5px; color: var(--ink-500); white-space: nowrap;">{{ $st->email }}</div>
        </div>
    </td>

    <!-- 3. Program -->
    <td style="white-space: nowrap;">
        <span style="font-weight: 600; color: var(--ink-900);">{{ $st->program_code ?: 'Not assigned' }}</span>
    </td>

    <!-- 4. Intake & Track -->
    <td style="white-space: nowrap; min-width: 140px;">
        <div style="font-weight: 500; color: var(--ink-900); white-space: nowrap;">{{ $st->intake_semester ?: 'Not assigned' }}</div>
        <div style="font-size: 11px; color: var(--ink-400); white-space: nowrap;">({{ $st->intake_type ?: 'Intake A' }})</div>
    </td>

    <!-- 5. Category -->
    <td style="white-space: nowrap;">
        <span class="badge-ds {{ $catBadge }}"><span class="badge-dot"></span>{{ $catLabel }}</span>
    </td>

    <!-- 6. Review Status -->
    <td>
        <div style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 12px; color: {{ $statusColor }};">
            <span style="width: 6px; height: 6px; border-radius: 50%; background: {{ $statusColor }};"></span>
            <span>{{ $statusWord }}</span>
        </div>
    </td>

    <!-- 7. Attached Form (Real submitted document only) -->
    <td>
        @if($st->credit_transfer_file && \Illuminate\Support\Facades\Storage::disk('public')->exists($st->credit_transfer_file))
            <a href="{{ asset('storage/' . $st->credit_transfer_file) }}" target="_blank" class="file-chip-btn" title="View submitted document" style="text-decoration: none;">
                <svg class="i i-sm"><use href="#i-file-check"/></svg>
                <span class="mono-text">{{ basename($st->credit_transfer_file) }}</span>
            </a>
        @elseif($st->credit_transfer_file)
            <a href="{{ asset('storage/' . $st->credit_transfer_file) }}" target="_blank" class="file-chip-btn" title="View attached document" style="text-decoration: none;">
                <svg class="i i-sm"><use href="#i-file-check"/></svg>
                <span class="mono-text">{{ basename($st->credit_transfer_file) }}</span>
            </a>
        @else
            <span style="color: var(--ink-400); font-size: 11.5px; font-style: italic;">No form attached</span>
        @endif
    </td>

    <!-- 8. Actions -->
    <td style="text-align: right; white-space: nowrap;">
        <button type="button" onclick="openStudentDrawer('{{ $st->id }}', '{{ addslashes($st->name) }}', '{{ $st->student_id }}', '{{ $st->email }}', '{{ $st->program_code ?: 'Not assigned' }}', '{{ $st->intake_semester ?: 'Not assigned' }}', '{{ $st->assignedPic ? $st->assignedPic->name : 'Unassigned' }}', '{{ $cat }}', '{{ $statusWord }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
            <span>Edit</span>
        </button>
        <button type="button" onclick="executeSoftDelete({{ $st->id }}, '{{ $st->student_id }}')" class="btn-ds btn-danger-ghost-ds btn-ds-sm" title="Move to trash ledger">
            <span>Archive</span>
        </button>
    </td>
</tr>
