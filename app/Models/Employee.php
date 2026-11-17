<?php

namespace App\Models;

use App\Models\Vitahr\AttendanceRecord;
use App\Models\Vitahr\Employee as VitahrEmployee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Local employee record for HR management.
 * Linked to Vitahr\Employee via vitahr_employee_id for attendance data.
 */
class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_number',
        'name_ar',
        'name_en',
        'nationality',
        'date_of_birth',
        'gender',
        'marital_status',
        'national_id',
        'place_of_registration',
        'photo',
        'phone',
        'email',
        'current_address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'department',
        'job_title',
        'direct_manager_id',
        'project_id',
        'contract_type',
        'employment_status',
        'hire_date',
        'probation_period',
        'contract_start_date',
        'contract_end_date',
        'basic_salary',
        'housing_allowance',
        'transportation_allowance',
        'other_allowances',
        'total_salary',
        'payment_method',
        'bank_account_number',
        'bank_name',
        'social_security_number',
        'notes',
        'vitahr_employee_id',
        'department_id',
        'job_title_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'basic_salary' => 'decimal:2',
        'housing_allowance' => 'decimal:2',
        'transportation_allowance' => 'decimal:2',
        'other_allowances' => 'decimal:2',
        'total_salary' => 'decimal:2',
    ];

    /**
     * Link to Vitahr employee for attendance and mobile app data
     */
    public function vitahrEmployee(): BelongsTo
    {
        return $this->belongsTo(VitahrEmployee::class, 'vitahr_employee_id', 'id');
    }

    /**
     * Department assigned to this employee
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Job title assigned to this employee
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class, 'job_title_id');
    }

    /**
     * Direct manager (self-referencing)
     */
    public function directManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'direct_manager_id');
    }

    /**
     * Subordinates (employees managed by this employee)
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'direct_manager_id');
    }

    /**
     * Project assigned to this employee
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Leave requests
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    /**
     * Payroll records
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Performance evaluations
     */
    public function performanceEvaluations(): HasMany
    {
        return $this->hasMany(PerformanceEvaluation::class);
    }

    /**
     * Disciplinary actions
     */
    public function disciplinaryActions(): HasMany
    {
        return $this->hasMany(DisciplinaryAction::class);
    }

    /**
     * Asset assignments
     */
    public function assetAssignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Documents
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Employee contracts
     */
    public function employeeContracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    /**
     * Employee contracts (new version)
     */
    public function employeeContractNews(): HasMany
    {
        return $this->hasMany(EmployeeContractNew::class);
    }

    /**
     * Recruitment records
     */
    public function recruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class);
    }

    /**
     * Attendance records (from Vitahr)
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'employee_id', 'vitahr_employee_id');
    }
}
