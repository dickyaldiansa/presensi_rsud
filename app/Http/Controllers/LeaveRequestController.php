<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        return view('leave-requests.index', [
            'requests' => $request->user()->leaveRequests()->with('reviewer')->latest()->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:leave,permission'],
            'leave_category' => ['nullable', 'required_if:type,leave', 'in:annual,sick,maternity,important,extended,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'contact_phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{8,25}$/'],
            'address_during_leave' => ['nullable', 'required_if:type,leave', 'string', 'max:500'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'required_if:type,permission', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'attachment.required_if' => 'Surat atau dokumen pendukung wajib dilampirkan untuk pengajuan izin.',
            'leave_category.required_if' => 'Jenis cuti wajib dipilih.',
            'address_during_leave.required_if' => 'Alamat selama cuti wajib diisi.',
            'contact_phone.regex' => 'Nomor yang dapat dihubungi tidak valid.',
        ]);

        $overlap = $request->user()->leaveRequests()->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['start_date' => 'Sudah ada pengajuan aktif pada rentang tanggal tersebut.']);
        }

        if ($request->hasFile('attachment')) {
            $data['attachment_original_name'] = $request->file('attachment')->getClientOriginalName();
            $data['attachment_path'] = $request->file('attachment')->store('leave-documents', 'local');
        }
        unset($data['attachment']);
        $request->user()->leaveRequests()->create($data);

        return back()->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan administrator.');
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest)
    {
        abort_unless($leaveRequest->user_id === $request->user()->id, 403);
        if ($leaveRequest->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.']);
        }
        $leaveRequest->update(['status' => 'cancelled']);

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    public function download(Request $request, LeaveRequest $leaveRequest)
    {
        abort_unless($request->user()->is_admin || $leaveRequest->user_id === $request->user()->id, 403);
        abort_unless($leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return Storage::disk('local')->download($leaveRequest->attachment_path, $leaveRequest->attachment_original_name);
    }
}
