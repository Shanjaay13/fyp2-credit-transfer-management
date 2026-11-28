<div class="vertical-form-fields">
<label>Name<input name="name" value="{{ $member?->name }}" required></label>
<label>University email<input name="email" type="email" value="{{ $member?->email }}" required></label>
@if(!$member)<label>Initial password<input name="password" type="password" minlength="12" required autocomplete="new-password"></label>@endif
<label>Assigned role<select name="role" required>
    @if($member?->isAdmissionsAdmin())<option value="" selected>Legacy role · select replacement</option>@endif
    @foreach(['lecturer'=>'Lecturer staff account', 'officer'=>'Administration Officer', 'pd'=>'Programme Director', 'dean'=>'Dean', 'admin'=>'System Administrator'] as $key=>$label)
    <option value="{{ $key }}" @selected($member?->portalRole() === $key || ($key === 'lecturer' && $member?->isLecturer()))>{{ $label }}</option>
    @endforeach
</select></label>
<label>PD programmes<select name="assigned_programmes[]" multiple>@foreach($programmes as $p)<option value="{{ $p->code }}" @selected(in_array($p->code, $member?->assigned_programmes ?? [$member?->program_code]))>{{ $p->name }}</option>@endforeach</select></label>
<label>Dean faculty<select name="staff_faculty"><option value="">Select faculty</option>@foreach($programmes->pluck('department')->filter()->unique() as $faculty)<option @selected($member?->staff_faculty === $faculty)>{{ $faculty }}</option>@endforeach</select></label>
<label class="wf-check"><input type="checkbox" name="can_import" value="1" @checked($member?->can_import_academic_data)> Can import academic data</label>
<label class="wf-check"><input type="checkbox" name="can_publish" value="1" @checked($member?->can_publish_academic_data ?? true)> Can publish academic data and plans</label>
</div>
<button class="wf-button wf-primary">{{ $member ? 'Save staff details' : 'Create staff account' }}</button>
