@php
    $placementRows = $template->modules->map(fn ($module) => [
        'module' => $module, 'code' => $module->module_code, 'name' => $module->module_name,
        'credits' => $module->credit_hours, 'semester' => $module->pivot->semester_no,
        'offerings' => json_decode($module->pivot->offered_terms ?? '[]', true) ?? [],
        'prerequisites' => $module->pivot->prerequisites === null
            ? array_values(array_filter([$module->prerequisite?->module_code]))
            : (json_decode($module->pivot->prerequisites, true) ?? []),
    ]);
@endphp
<section class="wf-panel review-anchor" id="template-grid">
    <h2>3 × 3 template preview</h2>
    @if($editable && ($modules->isNotEmpty() || $template->modules->isNotEmpty()))
        <p>Drag a module to a semester in {{ $template->track }}, or select the module and semester below. Set confirmed teaching dates under Edit placement.</p>
        <form method="POST" action="{{ route('portal.templates.placement', $template) }}" data-template-placement>
            @csrf
            <div class="wf-grid plan-generation-fields">
                <label>Module<select name="module_id" required>
                    <option value="">Select a module</option>
                    @foreach($modules->concat($template->modules) as $module)
                        <option value="{{ $module->id }}">{{ $module->module_code }} · {{ $module->module_name }}</option>
                    @endforeach
                </select></label>
                <label>Semester<select name="semester" required>
                    <option value="">Select semester</option>
                    @for($number = 1; $number <= 9; $number++)
                        <option value="{{ $number }}">Year {{ intdiv($number - 1, 3) + 1 }} · Sem {{ ($number - 1) % 3 + 1 }}</option>
                    @endfor
                </select></label>
            </div>
            <div class="wf-actions"><button class="wf-button">Save placement</button></div>
        </form>
        @if($modules->isNotEmpty())
            <h3>Available programme modules</h3>
            <ul class="template-available" role="list">
                @foreach($modules as $module)
                    <li draggable="true" data-template-module="{{ $module->id }}">{{ $module->module_code }} · {{ $module->module_name }}</li>
                @endforeach
            </ul>
        @endif
    @endif
    @unless($editable)<p class="wf-meta">Duplicate this template to move modules in a draft.</p>@endunless
    @include('roles.term-matrix', [
        'matrixYears' => \App\Support\StudyPlanMatrix::standardYears($placementRows),
        'matrixName' => $template->program_code.' · '.$template->track,
        'editableMatrix' => $editable,
    ])
</section>
