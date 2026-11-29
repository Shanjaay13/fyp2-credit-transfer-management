@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div class="card">
            <div class="card-header">
                <div>
                    <h1 class="page-title">Map CLOs for {{ $module->module_code }}</h1>
                    <p class="page-subtitle">Define Course Learning Outcomes and their mappings</p>
                </div>
            </div>

            <div class="card-body">
                <form action="{{ route('mapping.store', ['module_id' => $module->id]) }}" method="POST" id="mappingForm"
                    onsubmit="return prepareFormData()">
                    @csrf

                    <div class="flex justify-between items-center mb-6">
                        <div class="alert alert-warning d-none" id="cloWarning" role="alert">
                            <i class="fas fa-exclamation-triangle mr-2"></i> You must have at least one CLO!
                        </div>
                        <button type="button" id="addCLO" class="btn btn-primary">
                            <i class="fas fa-plus mr-2"></i> Add CLO
                        </button>
                    </div>

                    {{-- Assessment → CLO Table --}}
                    <div class="mb-8">
                        <h5 class="text-lg font-semibold text-gray-700 mb-4">Assessment to CLO Mapping</h5>
                        <div class="table-responsive">
                            <table class="table w-full" id="assessmentTable" style="table-layout: fixed; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="bg-primary text-white text-center align-middle">Assessment</th>
                                        @foreach ($clos as $index => $clo)
                                            <th
                                                class="bg-primary text-white clo-header clo-{{ $clo->id }} text-center align-middle">
                                                <div class="flex flex-col items-center justify-center">
                                                    <div class="clo-number font-medium">CLO{{ $index + 1 }}</div>
                                                    <input type="hidden" name="clo_ids[]" value="{{ $clo->id }}">
                                                    <button type="button"
                                                        class="remove-clo-btn mt-1 text-white hover:text-red-200"
                                                        data-clo="{{ $clo->id }}">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($assessments as $assessment)
                                        <tr class="hover:bg-gray-50">
                                            <td class="border-b border-gray-200 ">
                                                {{ $assessment->assessment_name }}
                                                <input type="hidden" name="assessment_ids[]" value="{{ $assessment->id }}">
                                            </td>
                                            @foreach ($clos as $clo)
                                                <td
                                                    class="border-b border-gray-200 clo-col clo-{{ $clo->id }} text-center align-middle">
                                                    <input type="checkbox" name="assessment_clo_{{ $assessment->id }}[]"
                                                        value="{{ $clo->id }}"
                                                        class="checkbox-lg h-5 w-5 text-primary rounded assessment-clo-checkbox"
                                                        data-assessment="{{ $assessment->id }}"
                                                        @if ($assessment->clos->contains($clo->id)) checked @endif>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- CLO → PLO Table --}}
                    <div class="mb-8">
                        <h5 class="text-lg font-semibold text-gray-700 mb-4">CLO to PLO Mapping</h5>
                        <div class="table-responsive">
                            <table class="table w-full" id="ploTable" style="table-layout: fixed; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="bg-primary text-white text-center align-middle">PLO</th>
                                        @foreach ($clos as $index => $clo)
                                            <th
                                                class="bg-primary text-white clo-header clo-{{ $clo->id }} text-center align-middle">
                                                <div class="flex flex-col items-center justify-center">
                                                    <div class="clo-number font-medium">CLO{{ $index + 1 }}</div>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($plos as $plo)
                                        <tr class="hover:bg-gray-50">
                                            <td class="border-b border-gray-200 ">
                                                {{ $plo->code }}
                                                <input type="hidden" name="plo_ids[]" value="{{ $plo->id }}">
                                            </td>
                                            @foreach ($clos as $clo)
                                                <td
                                                    class="border-b border-gray-200 clo-col clo-{{ $clo->id }} text-center align-middle">
                                                    <input type="checkbox" name="clo_plo_{{ $plo->id }}[]"
                                                        value="{{ $clo->id }}"
                                                        class="checkbox-lg h-5 w-5 text-primary rounded clo-plo-checkbox"
                                                        data-plo="{{ $plo->id }}"
                                                        @if ($clo->plos->contains($plo->id)) checked @endif>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>


                    <div class="mt-4 d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-secondary next-button">Save Mapping</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let cloCount = {{ $clos->count() }};
        const maxCLOs = 10;
        let nextCloNumber = cloCount + 1;
        let nextCloId = {{ $clos->max('id') ?? 0 }} + 1; // temporary IDs for new CLOs

        document.getElementById('addCLO').addEventListener('click', function() {
            if (cloCount >= maxCLOs) {
                alert(`You can only add up to ${maxCLOs} CLOs.`);
                return;
            }
            addCLOColumn(nextCloNumber, nextCloId);
            cloCount++;
            nextCloNumber++;
            nextCloId++;
        });

        function addCLOColumn(cloNum, cloId) {
            // Assessment Table header
            const assessmentTh = document.createElement('th');
            assessmentTh.className = `bg-primary text-white clo-header clo-${cloId} text-center align-middle`;
            assessmentTh.innerHTML = `
        <div class="flex flex-col items-center justify-center">
            <div class="clo-number font-medium">CLO${cloNum}</div>
            <input type="hidden" name="clo_ids[]" value="${cloId}">
            <button type="button" class="remove-clo-btn mt-1 text-white hover:text-red-200" data-clo="${cloId}">
                <i class="fas fa-times"></i>
            </button>
        </div>`;
            document.querySelector("#assessmentTable thead tr").appendChild(assessmentTh);

            // PLO Table header
            const ploTh = document.createElement('th');
            ploTh.className = `bg-primary text-white clo-header clo-${cloId} text-center align-middle`;
            ploTh.innerHTML = `
        <div class="flex flex-col items-center justify-center">
            <div class="clo-number font-medium">CLO${cloNum}</div>
        </div>`;
            document.querySelector("#ploTable thead tr").appendChild(ploTh);

            // Assessment table body (add CLO checkbox column)
            document.querySelectorAll("#assessmentTable tbody tr").forEach(row => {
                const aid = row.querySelector('input[name^="assessment_ids"]').value;
                const td = document.createElement('td');
                td.className = `border-b border-gray-200 clo-col clo-${cloId} text-center align-middle`;
                td.innerHTML = `
            <input type="checkbox" name="assessment_clo_${aid}[]" value="${cloId}"
                class="checkbox-lg h-5 w-5 text-primary rounded assessment-clo-checkbox"
                data-assessment="${aid}">`;
                row.appendChild(td);
            });

            // PLO table body (add CLO checkbox column)
            document.querySelectorAll("#ploTable tbody tr").forEach(row => {
                const pid = row.querySelector('input[name^="plo_ids"]').value;
                const td = document.createElement('td');
                td.className = `border-b border-gray-200 clo-col clo-${cloId} text-center align-middle`;
                td.innerHTML = `
            <input type="checkbox" name="clo_plo_${pid}[]" value="${cloId}"
                class="checkbox-lg h-5 w-5 text-primary rounded clo-plo-checkbox"
                data-plo="${pid}">`;
                row.appendChild(td);
            });
        }


        document.addEventListener('click', function(e) {
            if (e.target.closest('.remove-clo-btn')) {
                const cloId = e.target.closest('.remove-clo-btn').dataset.clo;
                document.querySelectorAll(`.clo-${cloId}`).forEach(col => col.remove());
                document.querySelectorAll(`input[name="clo_ids[]"][value="${cloId}"]`).forEach(el => el.remove());
                cloCount--;
                renumberCLOs();
                nextCloNumber = cloCount + 1;
                if (cloCount === 0) {
                    document.getElementById('cloWarning').classList.remove('d-none');
                }
            }
        });

        function renumberCLOs() {
            // Renumber assessment table headers
            document.querySelectorAll('#assessmentTable thead .clo-header').forEach((header, index) => {
                const numberDiv = header.querySelector('.clo-number');
                if (numberDiv) numberDiv.textContent = `CLO${index + 1}`;
            });

            // Renumber PLO table headers separately
            document.querySelectorAll('#ploTable thead .clo-header').forEach((header, index) => {
                const numberDiv = header.querySelector('.clo-number');
                if (numberDiv) numberDiv.textContent = `CLO${index + 1}`;
            });
        }


        function prepareFormData() {
            // remove any old processed hidden inputs
            document.querySelectorAll('[data-form-processed="true"]').forEach(el => el.remove());

            // collect assessment->CLOs
            const assessmentData = {};
            document.querySelectorAll('.assessment-clo-checkbox:checked').forEach(checkbox => {
                const aid = checkbox.dataset.assessment;
                if (!assessmentData[aid]) assessmentData[aid] = [];
                assessmentData[aid].push(checkbox.value);
            });

            // collect CLO->PLOs
            const ploData = {};
            document.querySelectorAll('.clo-plo-checkbox:checked').forEach(checkbox => {
                const pid = checkbox.dataset.plo;
                if (!ploData[pid]) ploData[pid] = [];
                ploData[pid].push(checkbox.value);
            });

            // add hidden fields for controller
            Object.entries(assessmentData).forEach(([id, values]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `assessment_clo[${id}]`;
                input.value = JSON.stringify(values);
                input.dataset.formProcessed = "true";
                document.getElementById('mappingForm').appendChild(input);
            });

            Object.entries(ploData).forEach(([id, values]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `clo_plo[${id}]`;
                input.value = JSON.stringify(values);
                input.dataset.formProcessed = "true";
                document.getElementById('mappingForm').appendChild(input);
            });

            if (cloCount === 0) {
                document.getElementById('cloWarning').classList.remove('d-none');
                return false;
            }
            return true;
        }
    </script>
@endpush
