<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LkhReport;
use App\Services\LkhWorkflow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LkhApprovalController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(LkhReport::STATUSES))],
            'month' => ['nullable', 'date_format:Y-m'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $counts = LkhReport::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $reports = LkhReport::with(['user.employeeCategory', 'latestRevision.reviewer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('month'), fn ($q) => $q->whereBetween('work_date', [$request->month.'-01', Carbon::createFromFormat('!Y-m', $request->month)->endOfMonth()->toDateString()]))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where(fn ($u) => $u->where('name', 'like', '%'.$request->search.'%')->orWhere('employee_id', 'like', '%'.$request->search.'%'))))
            ->orderByDesc('work_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.lkh.index', compact('reports', 'counts'));
    }

    public function show(LkhReport $lkhReport)
    {
        $lkhReport->load(['user.employeeCategory', 'revisions' => fn ($q) => $q->with('reviewer')->orderByDesc('revision_number')]);

        return view('lkh.show', ['report' => $lkhReport, 'isAdmin' => true]);
    }

    public function approve(Request $request, LkhReport $lkhReport, LkhWorkflow $workflow)
    {
        $data = $request->validate(['revision_id' => ['required', 'integer'], 'review_notes' => ['nullable', 'string', 'max:2000']]);
        $workflow->review($request->user(), $lkhReport, (int) $data['revision_id'], 'approved', $data['review_notes'] ?? null);

        return back()->with('success', 'LKH berhasil disetujui. Dokumen dan pengajuannya kini dikunci.');
    }

    public function requestRevision(Request $request, LkhReport $lkhReport, LkhWorkflow $workflow)
    {
        $data = $request->validate([
            'revision_id' => ['required', 'integer'],
            'review_notes' => ['required', 'string', 'max:2000'],
        ], ['review_notes.required' => 'Tuliskan catatan perbaikan agar pegawai mengetahui yang perlu diperbaiki.']);
        $workflow->review($request->user(), $lkhReport, (int) $data['revision_id'], 'needs_revision', $data['review_notes']);

        return back()->with('success', 'Permintaan perbaikan sudah dikirim. Pegawai dapat mengunggah revisi LKH.');
    }
}
