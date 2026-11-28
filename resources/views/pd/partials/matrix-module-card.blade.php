@php
    $isMpu = str_contains(strtoupper($mod->module_code), 'MPU') || str_contains(strtoupper($mod->classification->name ?? ''), 'COMPULSORY');
@endphp

<div class="module-drag-card {{ $isMpu ? 'is-mpu' : '' }}" 
     draggable="true" 
     id="mod-card-{{ $mod->id }}" 
     data-module-id="{{ $mod->id }}" 
     data-credit="{{ $mod->credit_hours }}" 
     data-code="{{ $mod->module_code }}" 
     data-name="{{ $mod->module_name }}" 
     ondragstart="handleDragStart(event)">
    
    <span class="material-symbols-outlined mod-drag-handle" title="Drag to reorder">drag_indicator</span>
    
    <div class="mod-card-content">
        <div class="mod-code-row">
            <span class="mod-code">{{ $mod->module_code }}</span>
            <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
        </div>
        <div class="mod-name">{{ $mod->module_name }}</div>
        <div class="mod-badges-row">
            @if($isMpu)
                <span class="mod-cat-tag mod-cat-mpu">MPU / Gen</span>
            @else
                <span class="mod-cat-tag mod-cat-core">{{ $mod->classification->name ?? 'Core' }}</span>
            @endif
            @if(isset($mod->prereq_met) && !$mod->prereq_met)
                <span class="mod-prereq-warning" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; font-weight: 700; padding: 2px 6px; border-radius: 4px; font-size: 11px; display: inline-flex; align-items: center; gap: 3px;" title="Prerequisite not met: {{ $mod->prerequisite ? $mod->prerequisite->module_code : 'Required' }}">
                    <span class="material-symbols-outlined" style="font-size: 13px;">warning</span>
                    <span>Pre Unmet ({{ $mod->prerequisite ? $mod->prerequisite->module_code : 'Required' }})</span>
                </span>
            @elseif($mod->prerequisite)
                <span class="mod-prereq-tag">Pre: {{ $mod->prerequisite->module_code }}</span>
            @endif
        </div>
    </div>

    <div class="mod-card-actions">
        <button type="button" class="mod-icon-btn" onclick="openEditModuleModal('{{ $studyPlan->id }}', '{{ $mod->id }}', '{{ $semNo }}', '{{ $mod->credit_hours }}', '{{ $mod->module_code }}', '{{ addslashes($mod->module_name) }}')" title="Edit module attributes">
            <span class="material-symbols-outlined" style="font-size: 15px;">edit</span>
        </button>
        <form action="{{ route('pd.remove-module', ['id' => $studyPlan->id, 'moduleId' => $mod->id]) }}" method="POST" onsubmit="return confirm('Remove {{ $mod->module_code }} from this study plan?')" style="margin: 0;">
            @csrf
            <button type="submit" class="mod-icon-btn btn-trash" title="Unlink module">
                <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
            </button>
        </form>
    </div>
</div>
