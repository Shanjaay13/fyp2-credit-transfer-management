<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\ExcludesDemoData;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use ExcludesDemoData;
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'student_id',
        'name',
        'email',
        'password',
        'role_id',
        'staff_position',
        'special_status_id',
        'program_code',
        'current_semester',
        'intake_semester',
        'intake_type',
        'student_type',
        'credit_transfer_file',
        'credit_transfer_status',
        'credit_transfer_reviewed_by',
        'credit_transfer_reviewed_at',
        'credit_transfer_remarks',
        'assigned_pic_id',
        'study_plan_id',
        'payment_status',
        'registration_file',
        'registration_notes',
    ];

    public function portalRole(): ?string
    {
        return match (true) {
            $this->isAdmin() => 'admin',
            $this->isOfficer() => 'officer',
            $this->isDean() => 'dean',
            $this->isPD() => 'pd',
            $this->isStudent() => 'student',
            default => null,
        };
    }

    public function isConsultant(): bool
    {
        return $this->isAdmissionsAdmin();
    }

    public function canManageApplications(): bool
    {
        return $this->isAdmin() || $this->isOfficer() || $this->isConsultant();
    }

    public function requiredCreditTotal(): int
    {
        $plan = $this->study_plan_id ? StudyPlan::withTrashed()->find($this->study_plan_id) : null;

        return $plan?->requiredCreditTotal() ?? (int) (Program::where('code', $this->program_code)->value('total_required_credits') ?? 0);
    }

    public function canAssignExemptionCases(): bool
    {
        return $this->isAdmin() || $this->isConsultant();
    }

    public function assignedPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_pic_id');
    }

    public function assignedStudents(): HasMany
    {
        return $this->hasMany(User::class, 'assigned_pic_id');
    }

    public function creditTransferReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credit_transfer_reviewed_by');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'sso_subject', 'sso_issuer',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_programmes' => 'array',
            'delegated_tasks' => 'array',
            'can_import_academic_data' => 'boolean',
            'can_publish_academic_data' => 'boolean',
            'email_verified_at' => 'datetime',
            'mfa_secret' => 'encrypted', 'mfa_recovery_codes' => 'encrypted:array', 'mfa_confirmed_at' => 'datetime', 'mfa_last_step' => 'integer',
            'credit_transfer_reviewed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function requiresApproval(): bool
    {
        return ($this->student_type && $this->student_type !== 'Normal')
            || (! empty($this->special_status_id) && (int) $this->special_status_id !== 0)
            || ! empty($this->credit_transfer_file);
    }

    public function isCreditTransferPending(): bool
    {
        return $this->credit_transfer_status === 'pending' || (empty($this->credit_transfer_status) && $this->requiresApproval());
    }

    public function isCreditTransferApproved(): bool
    {
        return $this->credit_transfer_status === 'approved';
    }

    public function isCreditTransferRejected(): bool
    {
        return $this->credit_transfer_status === 'rejected';
    }

    public function isSpecialStatusPending(): bool
    {
        return $this->requiresApproval() && ($this->credit_transfer_status === 'pending' || empty($this->credit_transfer_status));
    }

    public function isSpecialStatusApproved(): bool
    {
        return ! $this->requiresApproval() || $this->credit_transfer_status === 'approved';
    }

    public function isSpecialStatusRejected(): bool
    {
        return $this->requiresApproval() && $this->credit_transfer_status === 'rejected';
    }

    // Role helper methods
    public function isAdmin(): bool
    {
        return (int) $this->role_id === 1;
    }

    public function isDeanPD(): bool
    {
        return (int) $this->role_id === 2;
    }

    public function isDean(): bool
    {
        return (int) $this->role_id === 2 && $this->staff_position === 'dean';
    }

    public function isPD(): bool
    {
        return (int) $this->role_id === 2 && ! $this->isDean();
    }

    public function isLecturer(): bool
    {
        return (int) $this->role_id === 3;
    }

    public function isStudent(): bool
    {
        return (int) $this->role_id === 4;
    }

    public function isAdministrationOfficer(): bool
    {
        return (int) $this->role_id === 5;
    }

    public function isOfficer(): bool
    {
        return (int) $this->role_id === 5;
    }

    public function isCreditTransferAdmin(): bool
    {
        return (int) $this->role_id === 6;
    }

    public function isAdmissionsAdmin(): bool
    {
        return (int) $this->role_id === 6;
    }

    public function isAnyAdmin(): bool
    {
        return $this->isAdmin() || $this->isCreditTransferAdmin();
    }

    // Relationships
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function specialStatus(): BelongsTo
    {
        return $this->belongsTo(SpecialStatus::class)->withTrashed();
    }

    public function studyPlan(): BelongsTo
    {
        return $this->belongsTo(StudyPlan::class)->withTrashed();
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class, 'student_id');
    }
}
