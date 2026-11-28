<details>
    <summary>Edit placement</summary>
    <form method="POST" action="{{ route('portal.templates.module', $template) }}">
        @csrf
        <input type="hidden" name="code" value="{{ $module->module_code }}">
        <input type="hidden" name="name" value="{{ $module->module_name }}">
        <input type="hidden" name="credits" value="{{ $module->credit_hours }}">
        <input type="hidden" name="classification_id" value="{{ $module->classification_id }}">
        <label>Semester<input type="number" min="1" max="9" name="semester" value="{{ $semesterNo }}" required></label>
        <label>Prerequisite codes<input name="prerequisites" value="{{ implode(', ', $prerequisites) }}"></label>
        <label>Confirmed terms<input name="offerings" value="{{ implode(', ', $offerings) }}"></label>
        <button class="wf-button">Save placement</button>
    </form>
    <form method="POST" action="{{ route('portal.templates.module.archive', [$template, $module]) }}">
        @csrf
        <button class="wf-button">Archive placement</button>
    </form>
</details>
