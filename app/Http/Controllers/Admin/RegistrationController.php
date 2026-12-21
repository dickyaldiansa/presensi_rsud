<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function index()
    {
        return view('admin.registrations.index', [
            'registrations' => User::where('is_admin', false)
                ->whereIn('account_status', ['pending', 'rejected'])
                ->with('employmentReviewer')
                ->latest()->get(),
            'offices' => Office::where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::with('employeeCategory')->orderBy('name')->get(),
            'categories' => EmployeeCategory::orderBy('name')->get(),
        ]);
    }

    public function approve(Request $request, User $registration)
    {
        abort_if($registration->is_admin || $registration->account_status !== 'pending', 404);
        $data = $request->validate([
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
            'office_id' => ['required', Rule::exists('offices', 'id')->where('is_active', true)],
            'shift_id' => ['required', Rule::exists('shifts', 'id')],
        ]);
        if (! Shift::whereKey($data['shift_id'])->where('employee_category_id', $data['employee_category_id'])->exists()) {
            throw ValidationException::withMessages(['shift_id' => 'Shift tidak sesuai dengan kategori tenaga yang dipilih.']);
        }

        $registration->update([
            ...$data,
            'account_status' => 'active',
            'employment_reviewed_by' => $request->user()->id,
            'employment_reviewed_at' => now(),
            'employment_review_notes' => null,
        ]);
        AuditLog::record('registration.approved', $registration, 'Pendaftaran '.$registration->name.' disetujui.');
        $this->notifyRegistration($registration, true);

        return back()->with('success', "Pendaftaran {$registration->name} disetujui. Akun sudah dapat digunakan.");
    }

    public function reject(Request $request, User $registration)
    {
        abort_if($registration->is_admin || $registration->account_status !== 'pending', 404);
        $data = $request->validate(['review_notes' => ['required', 'string', 'min:5', 'max:500']]);
        $registration->update([
            'account_status' => 'rejected',
            'employment_reviewed_by' => $request->user()->id,
            'employment_reviewed_at' => now(),
            'employment_review_notes' => $data['review_notes'],
        ]);
        AuditLog::record('registration.rejected', $registration, 'Pendaftaran '.$registration->name.' ditolak.');
        $this->notifyRegistration($registration, false, $data['review_notes']);

        return back()->with('success', "Pendaftaran {$registration->name} ditolak.");
    }

    private function notifyRegistration(User $registration, bool $approved, ?string $reason = null): void
    {
        try {
            $registration->notify(new RegistrationStatusNotification($approved, $reason));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
