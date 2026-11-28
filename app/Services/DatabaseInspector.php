<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseInspector
{
    // Intentionally omit authentication material, private conversations, jobs and session tables.
    public const FIELDS = [
        'users' => ['id', 'student_id', 'name', 'email', 'role_id', 'staff_position', 'program_code', 'intake_semester', 'student_type', 'study_plan_id', 'payment_status', 'credit_transfer_status', 'created_at', 'deleted_at'],
        'roles' => ['id', 'name'], 'programs' => ['id', 'code', 'name', 'level', 'total_required_credits', 'is_active', 'deleted_at'],
        'intake_cohorts' => ['id', 'code', 'name', 'year', 'is_active', 'deleted_at'],
        'study_plans' => ['id', 'program_code', 'track', 'year', 'publication_status', 'curriculum_import_id', 'deleted_at'],
        'modules' => ['id', 'module_code', 'module_name', 'credit_hours', 'classification_id', 'prerequisite_module_id', 'deleted_at'],
        'study_plan_module' => ['id', 'study_plan_id', 'module_id', 'semester_no', 'prerequisites', 'offered_terms', 'deleted_at'],
        'academic_records' => ['id', 'student_id', 'module_id', 'grade', 'completion_semester', 'source_system', 'credit_award_id', 'source_synced_at', 'deleted_at'],
        'student_module_overrides' => ['id', 'student_id', 'module_id', 'override_type', 'semester_no', 'deleted_at'],
        'applications' => ['id', 'reference', 'name', 'student_id', 'program_code', 'intake', 'status', 'user_id', 'assigned_pic_id', 'reviewed_by', 'reviewed_at', 'payment_verified_at', 'created_at', 'deleted_at'],
        'application_documents' => ['id', 'application_id', 'kind', 'original_name', 'uploaded_by', 'verified_by', 'verified_at', 'deleted_at'],
        'exemption_assessments' => ['id', 'application_id', 'version', 'status', 'reviewer_id', 'study_plan_id', 'intake_track', 'credit_policy_id', 'reviewed_at'],
        'exemption_assessment_rows' => ['id', 'exemption_assessment_id', 'source_code', 'source_title', 'source_grade', 'source_credits', 'module_id', 'credit_kind', 'decision', 'exempted_credits', 'rationale'],
        'credit_policies' => ['id', 'program_code', 'cohort', 'version', 'authority_reference', 'rules', 'approved_by', 'created_at'],
        'credit_awards' => ['id', 'application_id', 'exemption_assessment_id', 'student_id', 'status', 'items', 'policy_snapshot', 'approved_by', 'decision_note', 'created_at', 'revoked_at', 'revocation_note'],
        'personal_study_plans' => ['id', 'application_id', 'version', 'status', 'curriculum_import_id', 'exemption_assessment_id', 'proposal', 'review_note', 'created_at'],
        'curriculum_imports' => ['id', 'original_name', 'target_study_plan_id', 'status', 'created_by', 'approved_by', 'approved_at', 'review_note'],
        'audit_logs' => ['id', 'user_id', 'subject_user_id', 'application_id', 'event_group', 'is_important', 'action', 'description', 'created_at'],
        'special_statuses' => ['id', 'name', 'deleted_at'], 'mqa_classifications' => ['id', 'name', 'min_credits'],
    ];

    public function query(string $table)
    {
        abort_unless(array_key_exists($table, self::FIELDS), 404);
        $q = DB::table($table);
        if (Schema::hasColumn($table, 'data_origin')) {
            $q->where(fn ($b) => $b->whereNull('data_origin')->orWhere('data_origin', '!=', 'confirmed_demo'));
        }

        return $q;
    }

    public function catalogue(): array
    {
        $out = [];
        foreach (self::FIELDS as $table => $fields) {
            if (Schema::hasTable($table)) {
                $out[] = ['table' => $table, 'label' => ucfirst(str_replace('_', ' ', $table)), 'count' => $this->query($table)->count()];
            }
        }

        return $out;
    }

    public function inspect(string $table, ?string $record = null): array
    {
        $columns = array_values(array_intersect(self::FIELDS[$table] ?? [], Schema::getColumnListing($table)));
        $q = $this->query($table)->select($columns);
        if ($record !== null) {
            abort_unless(ctype_digit($record) && in_array('id', $columns, true), 422);
            $q->where('id', $record);
        }
        if (in_array('id', $columns, true)) {
            $q->orderByDesc('id');
        }

        return ['columns' => $columns, 'rows' => $q->paginate(20)->withQueryString()];
    }
}
