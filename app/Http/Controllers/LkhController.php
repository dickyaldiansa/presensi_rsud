<?php

namespace App\Http\Controllers;

use App\Models\LkhReport;
use App\Models\LkhRevision;
use App\Services\LkhWorkflow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LkhController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(array_keys(LkhReport::STATUSES))],
        ]);
        $query = $request->user()->lkhReports();
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $reports = $query->with('latestRevision.reviewer')
            ->when($request->filled('month'), fn ($q) => $q->whereBetween('work_date', [$request->month.'-01', Carbon::createFromFormat('!Y-m', $request->month)->endOfMonth()->toDateString()]))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('work_date')->paginate(10)->withQueryString();

        return view('lkh.index', compact('reports', 'counts'));
    }

    public function store(Request $request, LkhWorkflow $workflow)
    {
        $data = $request->validate($this->documentRules() + [
            'work_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], $this->documentMessages());
        $report = $workflow->submit($request->user(), $data, $request->file('document'));

        return redirect()->route('lkh.show', $report)->with('success', 'LKH berhasil dikirim dan menunggu persetujuan administrator.');
    }

    public function show(Request $request, LkhReport $lkhReport)
    {
        abort_unless($lkhReport->user_id === $request->user()->id, 403);
        $lkhReport->load(['user.employeeCategory', 'revisions' => fn ($q) => $q->with('reviewer')->orderByDesc('revision_number')]);

        return view('lkh.show', ['report' => $lkhReport, 'isAdmin' => false]);
    }

    public function revise(Request $request, LkhReport $lkhReport, LkhWorkflow $workflow)
    {
        abort_unless($lkhReport->user_id === $request->user()->id, 403);
        $data = $request->validate($this->documentRules() + ['current_revision' => ['required', 'integer', 'min:1']], $this->documentMessages());
        $workflow->revise($request->user(), $lkhReport, $data, $request->file('document'));

        return back()->with('success', 'Perbaikan LKH berhasil dikirim. Dokumen sebelumnya tetap tersimpan dalam riwayat.');
    }

    public function document(Request $request, LkhRevision $lkhRevision)
    {
        abort_unless($request->user()->is_admin || $lkhRevision->report->user_id === $request->user()->id, 403);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($lkhRevision->document_path), 404, 'Dokumen tidak ditemukan.');
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        if ($request->boolean('preview') && $lkhRevision->mime_type === 'application/pdf') {
            return $disk->response($lkhRevision->document_path, $lkhRevision->document_original_name, $headers + ['Content-Type' => 'application/pdf'], 'inline');
        }

        return $disk->download($lkhRevision->document_path, $lkhRevision->document_original_name, $headers);
    }

    private function documentRules(): array
    {
        return [
            'description' => ['required', 'string', 'max:2000'],
            'document' => ['required', 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:10240'],
        ];
    }

    private function documentMessages(): array
    {
        return [
            'document.required' => 'Pilih dokumen LKH yang akan diunggah.',
            'document.mimes' => 'Dokumen harus berupa PDF, DOC, atau DOCX yang valid.',
            'document.extensions' => 'Ekstensi dokumen harus .pdf, .doc, atau .docx.',
            'document.max' => 'Ukuran dokumen maksimal 10 MB.',
            'work_date.before_or_equal' => 'Tanggal LKH tidak boleh melewati hari ini.',
        ];
    }
}
