<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EmployeeDocument;
use App\Models\User;
use App\Services\EmployeeDocumentStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BiodataController extends Controller
{
    public function edit(Request $request)
    {
        return $this->page($request->user(), false);
    }

    public function showEmployee(User $employee)
    {
        abort_if($employee->is_admin, 404);

        return $this->page($employee, true);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'alamat' => ['nullable', 'string', 'max:2000'],
            'no_hp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:255'],
        ], ['no_hp.regex' => 'Nomor HP harus berisi nomor telepon yang valid.']);
        DB::transaction(function () use ($request, $data) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (! $user->pegawai) {
                throw ValidationException::withMessages(['biodata' => 'Biodata resmi belum terhubung. Hubungi administrator untuk melengkapi data pegawai.']);
            }
            $user->pegawai->update($data);
            AuditLog::record('employee.biodata_updated', $user->pegawai, 'Pegawai memperbarui alamat dan kontak biodata.', ['fields' => array_keys($data)]);
        });

        return back()->with('success', 'Biodata kontak berhasil diperbarui.');
    }

    public function upload(Request $request, EmployeeDocumentStorage $storage)
    {
        $data = $request->validate($this->documentRules() + ['type' => ['required', Rule::in(array_keys(EmployeeDocument::TYPES))]], $this->documentMessages());
        $storage->upload($request->user(), $data + ['title' => null], $request->file('document'));

        return redirect()->route('biodata.edit', ['tab' => 'berkas'])->with('success', 'Berkas berhasil diunggah dan langsung tersimpan tanpa verifikasi administrator.');
    }

    public function replace(Request $request, EmployeeDocument $employeeDocument, EmployeeDocumentStorage $storage)
    {
        abort_unless($employeeDocument->user_id === $request->user()->id, 403);
        $data = $request->validate($this->documentRules() + ['version' => ['required', 'integer', 'min:1']], $this->documentMessages());
        $storage->replace($request->user(), $employeeDocument, $data + ['title' => null], $request->file('document'));

        return redirect()->route('biodata.edit', ['tab' => 'berkas'])->with('success', 'Berkas berhasil diganti. Dokumen terbaru langsung tersedia.');
    }

    public function document(Request $request, EmployeeDocument $employeeDocument)
    {
        abort_unless($request->user()->is_admin || $employeeDocument->user_id === $request->user()->id, 403);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($employeeDocument->document_path), 404, 'Berkas tidak ditemukan.');
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        if ($request->boolean('preview') && in_array($employeeDocument->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return $disk->response($employeeDocument->document_path, $employeeDocument->original_name, $headers + ['Content-Type' => $employeeDocument->mime_type], 'inline');
        }

        return $disk->download($employeeDocument->document_path, $employeeDocument->original_name, $headers);
    }

    private function page(User $employee, bool $isAdmin)
    {
        $employee->load(['pegawai', 'employeeCategory', 'office']);
        $documents = $employee->employeeDocuments()->orderBy('type')->orderByDesc('created_at')->orderByDesc('id')->get()->groupBy('type');

        return view('biodata.edit', compact('employee', 'documents', 'isAdmin'));
    }

    private function documentRules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:150'],
            'document' => [
                'bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240',
                function ($attribute, $file, $fail) {
                    $expected = match (strtolower($file->getClientOriginalExtension())) {
                        'pdf' => 'application/pdf',
                        'jpg', 'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        default => null,
                    };
                    if ($file->getMimeType() !== $expected) {
                        $fail('Isi berkas tidak sesuai dengan ekstensinya. Gunakan PDF, JPG, atau PNG dengan format yang benar.');
                    }
                },
            ],
        ];
    }

    private function documentMessages(): array
    {
        return [
            'document.required' => 'Pilih berkas yang akan diunggah.',
            'document.mimes' => 'Berkas harus berupa PDF, JPG, atau PNG yang valid.',
            'document.extensions' => 'Ekstensi berkas harus .pdf, .jpg, .jpeg, atau .png.',
            'document.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
