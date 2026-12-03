<?php

namespace App\Observers;

use App\Models\Employee;
use App\Models\Vitahr\Employee as VitahrEmployee;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * One-way sync: local Employee -> Vitahr Employee.
 * Runs after the local transaction commits, so a rolled-back save never leaves an orphan in Vitahr.
 */
class EmployeeObserver implements ShouldHandleEventsAfterCommit
{
    public function created(Employee $employee): void
    {
        $this->syncToVitahr($employee);
    }

    public function updated(Employee $employee): void
    {
        $this->syncToVitahr($employee);
    }

    public function deleted(Employee $employee): void
    {
        $this->syncToVitahr($employee);
    }

    public function restored(Employee $employee): void
    {
        $this->syncToVitahr($employee);
    }

    protected function syncToVitahr(Employee $employee): void
    {
        try {
            $data = [
                'emp_name' => $employee->name_ar ?: $employee->name_en,
                'is_active' => $employee->employment_status === 'active' && ! $employee->trashed(),
            ];

            // The link is the only matching key; employee_number is never used to match.
            if ($employee->vitahr_employee_id) {
                $vitahr = VitahrEmployee::find($employee->vitahr_employee_id);

                if (! $vitahr) {
                    // Linked record no longer exists in Vitahr: do not silently create a replacement.
                    $this->notifyFailure($employee, 'سجل نظام الحضور المرتبط بهذا الموظف غير موجود. أزل الربط ثم احفظ لإنشاء سجل جديد، أو اربطه بسجل آخر.');

                    return;
                }

                // employee_number is owned by Vitahr (EMP-xxxxxx) and is never overwritten.
                $vitahr->update($data);

                return;
            }

            $vitahr = DB::connection('vitahr')->transaction(function () use ($data) {
                // Same numbering scheme as Vitahr's own create page.
                $vitahr = VitahrEmployee::create($data + ['employee_number' => 'TMP-' . Str::uuid()]);
                $vitahr->update(['employee_number' => sprintf('EMP-%06d', $vitahr->id)]);

                return $vitahr;
            });

            $employee->vitahr_employee_id = $vitahr->id;
            $employee->saveQuietly();
        } catch (\Throwable $e) {
            $this->notifyFailure($employee, $e->getMessage());
        }
    }

    protected function notifyFailure(Employee $employee, string $reason): void
    {
        Log::warning('Vitahr employee sync failed', [
            'employee_id' => $employee->id,
            'vitahr_employee_id' => $employee->vitahr_employee_id,
            'error' => $reason,
        ]);

        Notification::make()
            ->danger()
            ->title('فشلت المزامنة مع نظام الحضور')
            ->body($reason)
            ->persistent()
            ->send();
    }
}
