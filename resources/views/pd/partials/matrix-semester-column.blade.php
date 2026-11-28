<div class="matrix-sem-column" id="sem-col-{{ $semNo }}">
    <div class="matrix-sem-header" style="border-top-color: {{ $accentColor }};">
        <div class="sem-header-title">
            <span>{{ $semLabel }}</span>
        </div>
        <div class="sem-header-badge">
            <span class="sem-badge-credits" id="sem-badge-{{ $semNo }}">{{ $credits }} Cr</span>
        </div>
    </div>

    <!-- DROPZONE CONTAINER -->
    <div class="matrix-dropzone" 
         id="dropzone-{{ $semNo }}" 
         data-semester="{{ $semNo }}"
         ondragover="handleDragOver(event)" 
         ondragenter="handleDragEnter(event)" 
         ondragleave="handleDragLeave(event)" 
         ondrop="handleDrop(event, {{ $semNo }})">

        @foreach($modules as $mod)
            @php
                $cName = strtoupper($mod->classification->name ?? '');
                $code = strtoupper($mod->module_code ?? '');
                
                if (str_contains($code, 'MPU') || str_contains($cName, 'COMPULSORY')) {
                    $catClass = 'cat-compulsory';
                    $catLabel = 'Compulsory';
                } elseif (str_contains($cName, 'DISCIPLINE')) {
                    $catClass = 'cat-discipline';
                    $catLabel = 'Discipline';
                } elseif (str_contains($cName, 'ELECTIVE')) {
                    $catClass = 'cat-elective';
                    $catLabel = 'Elective';
                } elseif (str_contains($cName, 'INDUSTRY') || str_contains($cName, 'TRAINING') || str_contains($cName, 'INTERNSHIP')) {
                    $catClass = 'cat-industry';
                    $catLabel = 'Industry';
                } else {
                    $catClass = 'cat-core';
                    $catLabel = 'Core';
                }
            @endphp
            <div class="module-drag-card {{ $catClass }}" 
                 draggable="true" 
                 id="mod-card-{{ $mod->id }}" 
                 data-module-id="{{ $mod->id }}" 
                 data-credit="{{ $mod->credit_hours }}" 
                 data-code="{{ $mod->module_code }}" 
                 data-name="{{ $mod->module_name }}" 
                 data-classification="{{ strtolower($catLabel) }}"
                 data-cat-class="{{ $catClass }}"
                 data-prereq="{{ $mod->prerequisite->module_code ?? '' }}"
                 ondragstart="handleDragStart(event)">
                
                <span class="material-symbols-outlined mod-drag-handle" title="Drag to reorder">drag_indicator</span>
                
                <div class="mod-card-content">
                    <div class="mod-code-row">
                        <span class="mod-code">{{ $mod->module_code }}</span>
                        <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
                    </div>
                    <div class="mod-name">{{ $mod->module_name }}</div>
                    <div class="mod-badges-row">
                        <span class="mod-cat-tag">{{ $mod->classification->name ?? $catLabel }}</span>
                        @if($mod->prerequisite)
                            <span class="mod-prereq-tag">Pre: {{ $mod->prerequisite->module_code }}</span>
                        @endif
                    </div>
                </div>

                <div class="mod-card-actions">
                    <button type="button" class="mod-icon-btn" onclick="openEditModuleModal('{{ $studyPlan->id }}', '{{ $mod->id }}', '{{ $semNo }}', '{{ $mod->credit_hours }}', '{{ $mod->module_code }}', '{{ addslashes($mod->module_name) }}')" title="Edit module attributes">
                        <span class="material-symbols-outlined" style="font-size: 15px;">edit</span>
                    </button>
                    <button type="button" class="mod-icon-btn btn-trash" onclick="unlinkModuleAjax('{{ $mod->id }}')" title="Unlink module">
                        <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
                    </button>
                </div>
            </div>
        @endforeach

        <div class="empty-drop-placeholder" id="empty-hint-{{ $semNo }}" style="{{ $modules->count() > 0 ? 'display: none;' : '' }}">
            <span class="material-symbols-outlined" style="font-size: 20px; color: #94a3b8;">move_to_inbox</span>
            <span>Drop modules here</span>
        </div>
    </div>

    <!-- QUICK ADD BUTTON -->
    <button type="button" class="matrix-quick-add-btn" onclick="openAddModuleModal({{ $semNo }})">
        <span class="material-symbols-outlined" style="font-size: 16px;">add</span>
        <span>Add to Sem {{ $semNo }}</span>
    </button>

    <!-- LIME GREEN / MINT SUBTOTAL FOOTER -->
    <div class="matrix-sem-subtotal">
        <span>Subtotal:</span>
        <strong id="sem-total-{{ $semNo }}">{{ $credits }} Credits</strong>
    </div>
</div>
