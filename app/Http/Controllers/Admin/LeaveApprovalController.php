<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LeaveApprovalController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', 'in:pending,approved,rejected,cancelled'], 'type' => ['nullable', 'in:leave,permission']]);
        $items = LeaveRequest::with(['user.employeeCategory', 'reviewer'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.leave-requests.index', ['requests' => $items]);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        $this->ensurePending($leaveRequest);
        $leaveRequest->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_notes' => null]);

        return back()->with('success', 'Pengajuan pegawai berhasil disetujui.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $this->ensurePending($leaveRequest);
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:500']]);
        $leaveRequest->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_notes' => $data['review_notes']]);

        return back()->with('success', 'Pengajuan pegawai ditolak.');
    }

    private function ensurePending(LeaveRequest $leaveRequest): void
    {
        if ($leaveRequest->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'Pengajuan ini sudah diproses atau dibatalkan.']);
        }
    }
}
