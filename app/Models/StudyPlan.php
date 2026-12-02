<?php

namespace App\Models;

use App\Models\Concerns\ExcludesDemoData;
use App\Services\PlanGovernance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class StudyPlan extends Model
{
    use ExcludesDemoData;
    use SoftDeletes;

    protected $fillable = ['track', 'year', 'program_code', 'is_active', 'original_matrix_snapshot', 'publication_status', 'curriculum_import_id', 'curriculum_track_key', 'admission_intake', 'updated_by'];

    protected static function booted(): void
    {
        static::updating(function ($plan) {
            if (array_diff(array_keys($plan->getDirty()), ['publication_status', 'updated_at', 'deleted_at', 'updated_by'])) {
                PlanGovernance::editable($plan);
            }
        });
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'study_plan_module')
            ->withPivot('semester_no', 'prerequisites', 'offered_terms', 'cohort_offerings')->wherePivotNull('deleted_at');
    }

    public function intakeKey(): ?string
    {
        return $this->curriculum_track_key
            ?? (preg_match('/^(?:(?:Intake|Track)\s+([A-Z0-9_-]+)(?:\s|$)|([A-Z0-9])$)/i', $this->track, $match) ? strtoupper($match[1] ?: $match[2]) : null);
    }

    public function scheduledAdmissionTerms(): array
    {
        return $this->modules->flatMap(fn ($module) => array_keys(json_decode($module->pivot->cohort_offerings ?? '[]', true)))
            ->unique()->sort()->values()->all();
    }

    public function matchesAdmission(string $cohort, ?string $term): bool
    {
        if ($this->admission_intake !== null) {
            return $this->admission_intake === $cohort;
        }
        $scheduled = $this->scheduledAdmissionTerms();

        return ! $scheduled || in_array($term, $scheduled, true);
    }

    public function linkModule(int $moduleId, array $allocation): void
    {
        PlanGovernance::editable($this);
        $placement = ['semester_no' => $allocation['semester_no'], 'deleted_at' => null];
        if (array_key_exists('prerequisites', $allocation)) {
            $terms = $allocation['offered_terms'] ?? [];
            $cohorts = $allocation['cohort_offerings'] ?? json_decode(DB::table('study_plan_module')
                ->where('study_plan_id', $this->id)->where('module_id', $moduleId)->value('cohort_offerings') ?? '[]', true);
            $placement += [
                'prerequisites' => json_encode($allocation['prerequisites']),
                'offered_terms' => json_encode($terms),
                'cohort_offerings' => json_encode(array_filter(array_map(fn ($dates) => array_values(array_intersect($dates, $terms)), $cohorts))),
            ];
        }
        DB::table('study_plan_module')->updateOrInsert(
            ['study_plan_id' => $this->id, 'module_id' => $moduleId],
            $placement
        );
    }

    public function unlinkModule(int $moduleId): void
    {
        PlanGovernance::editable($this);
        DB::table('study_plan_module')->where('study_plan_id', $this->id)
            ->where('module_id', $moduleId)->whereNull('deleted_at')->update(['deleted_at' => now()]);
    }

    public function replaceModules(array $allocations): void
    {
        PlanGovernance::editable($this);
        DB::transaction(function () use ($allocations) {
            DB::table('study_plan_module')->where('study_plan_id', $this->id)
                ->whereNull('deleted_at')->update(['deleted_at' => now()]);
            foreach ($allocations as $moduleId => $allocation) {
                $this->linkModule((int) $moduleId, $allocation);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function requiredCreditTotal(): int
    {
        if ($this->curriculum_import_id) {
            $import = CurriculumImport::withTrashed()->find($this->curriculum_import_id);
            $track = collect($import?->confirmed['tracks'] ?? [])->firstWhere('study_plan_id', $this->id);
            if ($track) {
                return (int) array_sum(array_column($track['modules'], 'credits'));
            }
        }

        return (int) (Program::where('code', $this->program_code)->value('total_required_credits') ?? 0);
    }
}
