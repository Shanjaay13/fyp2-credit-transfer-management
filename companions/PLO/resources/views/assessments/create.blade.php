@extends('layouts.app')

@section('content')
    <div class="container">
        <a href="{{ route('modules.create') }}" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>

        <div class="assessment-container">
            <div class="page-header">
                <h1 class="page-title">Add Assessments</h1>
            </div>

            @if (session('error'))
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    {{ session('error') }}
                </div>
            @endif

            <div class="module-info">
                <h4 class="module-name">Module: {{ $module->module_code }}</h4>
                <p class="module-meta">Number of Assessments: {{ $module->num_assessments }}</p>
            </div>

            <form action="{{ route('assessments.store', ['module_id' => $module->id]) }}" method="POST"
                id="assessmentsForm">
                @csrf
                <div id="assessments-container">
                    @if ($module->assessments->count() > 0)
                        {{-- Editing existing assessments --}}
                        @foreach ($module->assessments as $index => $assessment)
                            <div class="assessment-item">
                                <h5>Assessment {{ $index + 1 }}</h5>

                                <div class="mb-3">
                                    <label class="form-label">Assessment Name</label>
                                    <input type="text" name="assessment_name[]" class="form-control"
                                        value="{{ old('assessment_name.' . $index, $assessment->assessment_name) }}"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Weightage (%)</label>
                                    <input type="number" name="weightage[]" class="form-control weightage-input"
                                        min="1" max="100"
                                        value="{{ old('weightage.' . $index, $assessment->weightage) }}" required>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="is_final[{{ $index }}]" value="1"
                                            class="form-check-input final-exam-checkbox"
                                            {{ $assessment->is_final ? 'checked' : '' }}>
                                        <label class="form-check-label">Mark as Final Exam</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        {{-- First-time creating assessments --}}
                        @for ($i = 1; $i <= $module->num_assessments; $i++)
                            <div class="assessment-item">
                                <h5>Assessment {{ $i }}</h5>
                                <div class="mb-3">
                                    <label class="form-label">Assessment Name</label>
                                    <input type="text" name="assessment_name[]" class="form-control"
                                        value="A{{ $i }}_{{ $module->module_code }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Weightage (%)</label>
                                    <input type="number" name="weightage[]" class="form-control weightage-input"
                                        min="1" max="100" required>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="is_final[{{ $i - 1 }}]" value="1"
                                            class="form-check-input final-exam-checkbox">
                                        <label class="form-check-label">Mark as Final Exam</label>
                                    </div>
                                </div>
                            </div>
                        @endfor
                    @endif
                </div>

                <div id="weightage-total" class="weightage-total">Total: 0%</div>
                <div id="weightage-message" class="weightage-message"></div>

                @if ($module->num_assessments > 1)
                    <button type="button" id="equal-distribute-btn" class="btn btn-primary btn-distribute btn-block">
                        <i class="fas fa-balance-scale mr-2"></i> Distribute Weightage Equally
                    </button>
                @endif

                <div class="mt-4 d-flex justify-content-between align-items-center">
                    <button type="submit" class="btn btn-secondary next-button disabled">Save Assessments</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            updateTotalWeightage();

            $(document).on('input', '.weightage-input', updateTotalWeightage);
            $(document).on('change', '.final-exam-checkbox', handleFinalExamSelection);

            $('#equal-distribute-btn').click(function(e) {
                e.preventDefault();
                distributeWeightageEqually();
            });

            function handleFinalExamSelection() {
                // Ensure only one final exam can be selected
                $('.final-exam-checkbox').not(this).prop('checked', false);
            }

            function updateTotalWeightage() {
                let total = 0;
                let valid = true;

                $('.weightage-input').each(function() {
                    let value = parseInt($(this).val()) || 0;

                    if (value < 1 || value > 100) {
                        $(this).removeClass('valid-input').addClass('invalid-input');
                        valid = false;
                    } else {
                        $(this).removeClass('invalid-input').addClass('valid-input');
                    }

                    total += value;
                });

                $('#weightage-total').text('Total: ' + total + '%')
                    .toggleClass('invalid-total', total !== 100)
                    .toggleClass('valid-total', total === 100);

                let message = $('#weightage-message');
                if (total < 100) {
                    message.text((100 - total) + '% remaining to reach 100%');
                } else if (total === 100) {
                    message.text('Perfect! Total weightage is 100%');
                } else {
                    message.text((total - 100) + '% over 100% limit');
                }

                message.toggleClass('invalid-total', total !== 100)
                    .toggleClass('valid-total', total === 100);

                // Enable/disable Next button
                const nextBtn = $('.next-button');
                if (valid && total === 100) {
                    nextBtn.prop('disabled', false)
                        .removeClass('btn-secondary disabled')
                        .addClass('btn-primary');
                    nextBtn.attr('onclick', '');
                } else {
                    nextBtn.prop('disabled', true)
                        .removeClass('btn-primary')
                        .addClass('btn-secondary disabled');
                    nextBtn.attr('onclick', 'return false;');
                }
            }

            function distributeWeightageEqually() {
                const count = {{ $module->num_assessments }};
                if (count > 1) {
                    const equalValue = Math.floor(100 / count);
                    let remainder = 100 % count;

                    $('.weightage-input').each(function(index) {
                        let value = equalValue + (index < remainder ? 1 : 0);
                        $(this).val(value).trigger('input');
                    });
                }
            }

            function validateForm(e) {
                let totalWeightage = 0;
                let valid = true;

                $('.weightage-input').each(function() {
                    let value = parseInt($(this).val()) || 0;

                    if (value < 1 || value > 100) {
                        alert('Each assessment weightage must be between 1% and 100%');
                        $(this).focus();
                        valid = false;
                        return false; // break loop
                    }

                    totalWeightage += value;
                });

                if (!valid) {
                    e.preventDefault();
                    return false;
                }

                if (totalWeightage !== 100) {
                    alert('Total weightage must be exactly 100%. Current total: ' + totalWeightage + '%');
                    e.preventDefault();
                    return false;
                }

                return true; // allow submission
            }

            $('#assessmentsForm').submit(validateForm);
        });
    </script>
@endpush

@push('styles')
    <style>
        .assessment-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: rgb(219, 138, 52);
            font-weight: 600;
            margin: 0;
        }

        .back-btn {
            color: rgb(219, 138, 52);
            font-size: 1.5rem;
            transition: all 0.3s;
        }

        .back-btn:hover {
            color: rgb(243, 135, 20);
            transform: translateX(-3px);
        }

        .module-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            border-left: 4px solid rgb(219, 138, 52);
        }

        .module-name {
            color: rgb(219, 138, 52);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .module-meta {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .assessment-item {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid rgb(219, 138, 52);
        }

        .assessment-item h5 {
            color: rgb(28, 26, 26);
            font-weight: 600;
            margin-bottom: 15px;
        }

        .form-label {
            font-weight: 500;
            color: rgb(28, 26, 26);
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 4px;
            padding: 10px 15px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: rgb(219, 138, 52);
            box-shadow: 0 0 0 0.2rem rgba(219, 138, 52, 0.25);
        }

        .form-check {
            margin-top: 10px;
        }

        .form-check-input:checked {
            background-color: rgb(219, 138, 52);
            border-color: rgb(219, 138, 52);
        }

        .form-check-label {
            color: rgb(28, 26, 26);
            font-weight: 500;
        }

        .weightage-total {
            font-size: 1.1rem;
            font-weight: 600;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
            margin: 20px 0;
            text-align: center;
        }

        .weightage-message {
            font-weight: 500;
            margin-bottom: 15px;
            text-align: center;
        }

        .btn-primary {
            background-color: rgb(219, 138, 52);
            border: none;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s;
            color: white;
        }

        .btn-primary:hover {
            background-color: rgb(243, 135, 20);
            transform: translateY(-2px);
        }

        .btn-distribute {
            background-color: rgb(219, 138, 52);
            border: none;
            margin-bottom: 20px;
            color: white;
        }

        .btn-distribute:hover {
            background-color: rgb(243, 135, 20);
        }

        .alert {
            border-radius: 4px;
        }

        .valid-total {
            color: #27ae60;
        }

        .invalid-total {
            color: #e74c3c;
        }
    </style>
@endpush
