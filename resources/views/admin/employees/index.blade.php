@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('heading', 'Data pegawai')
@section('content')
<section class="panel employee-panel">
    <p class="muted">Sumber data: daftar resmi pegawai lokal presensi.</p>
    <div class="panel-head"><div><span class="eyebrow">MANAJEMEN PEGAWAI</span><h3>{{ $employees->total() }} pegawai sesuai filter</h3></div><a class="btn primary" href="{{ route('admin.employees.create') }}">+ Tambah Pegawai</a></div>
    @if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="employee-search employee-status-filter" method="get">
        <label for="employee-search">Cari pegawai<input id="employee-search" type="search" name="search" value="{{ request('search') }}" placeholder="Nama, NIK, atau departemen" maxlength="100"></label>
        <label for="employee-status">Status akun<select id="employee-status" name="status">
            @foreach(['all' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif', 'pending' => 'Menunggu persetujuan', 'rejected' => 'Ditolak', 'needs_correction' => 'Perlu koreksi'] as $value => $label)
            <option value="{{ $value }}" @selected(request('status', 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button class="btn secondary" type="submit">Tampilkan</button>
        @if(request('search') || (request('status') && request('status') !== 'all'))<a class="employee-filter-reset" href="{{ route('admin.employees.index') }}">Reset</a>@endif
    </form>
    <div class="report-table-wrap"><table class="report-table employee-table"><thead><tr><th>Pegawai</th><th>NIK</th><th>Status</th><th>Kategori</th><th>Departemen</th><th>Jabatan</th><th>Shift</th><th>Foto wajah</th><th>Aksi</th></tr></thead><tbody>
    @forelse($employees as $employee)
        <tr>
            <td><div class="employee-cell"><span class="employee-mini-avatar">@if($employee->avatar)<img src="{{ asset('storage/'.$employee->avatar) }}" alt="">@else{{ strtoupper(substr($employee->name,0,1)) }}@endif</span><span><strong>{{ $employee->name }}</strong><small>{{ $employee->email ?? 'Belum memiliki akun presensi' }}</small></span></div></td>
            <td>{{ $employee->employee_id ?? $employee->pegawai?->no_ktp }}@if($employee->pegawai && ! $employee->pegawai->ktp_valid)<br><strong class="field-error">KTP perlu dikoreksi</strong>@endif</td>
            <td><span class="employee-status-badge {{ $employee->account_status }}">{{ $employee->account_status_label }}</span></td>
            <td>{{ $employee->employeeCategory?->name ?? '-' }}</td><td>{{ $employee->department }}</td><td>{{ $employee->position }}</td>
            <td><span class="badge neutral">@if($employee->shift){{ $employee->shift->name }} &middot; {{ substr($employee->shift->start_time,0,5) }}&ndash;{{ substr($employee->shift->end_time,0,5) }}@else Pilih saat presensi masuk @endif</span></td>
            <td>@if($employee->pendingFacePhotoRequest)<span class="face-pending">Menunggu validasi</span>@elseif($employee->avatar && $employee->profile_photo_verified_at)<span class="face-ready">Disetujui</span>@else<span class="face-missing">Belum disetujui</span>@endif</td>
            <td><div class="employee-row-actions">
                <a class="table-action" href="{{ route('admin.employees.biodata', $employee) }}">Biodata &amp; Berkas</a>
                <a class="table-action" href="{{ route('admin.reports.monthly.show', ['employee' => $employee->id]) }}">Presensi</a>
                <a class="table-action" href="{{ route('admin.employees.edit', $employee) }}">Periksa / Edit &rarr;</a>
                @if(in_array($employee->account_status, ['active', 'inactive'], true))
                    @php($deactivate = $employee->account_status === 'active')
                    <form method="post" action="{{ route('admin.employees.status.update', $employee) }}" data-employee-name="{{ $employee->name }}" data-deactivate="{{ $deactivate ? 'true' : 'false' }}" onsubmit="return confirm((this.dataset.deactivate === 'true' ? 'Nonaktifkan akun ' : 'Aktifkan kembali akun ') + this.dataset.employeeName + '?' + (this.dataset.deactivate === 'true' ? ' Pegawai tidak dapat login atau presensi. Riwayat tetap tersimpan.' : ' Pegawai dapat login dan presensi kembali.'))">
                        @csrf @method('PUT')
                        <input type="hidden" name="account_status" value="{{ $deactivate ? 'inactive' : 'active' }}">
                        <button class="employee-status-action {{ $deactivate ? 'deactivate' : 'activate' }}" type="submit">{{ $deactivate ? 'Nonaktifkan' : 'Aktifkan kembali' }}</button>
                    </form>
                @elseif(in_array($employee->account_status, ['pending', 'rejected'], true))
                    <a class="table-action" href="{{ route('admin.registrations.index') }}">Lihat pendaftaran</a>
                @endif
            </div></td>
        </tr>
    @empty<tr><td colspan="9"><div class="empty-state">Pegawai tidak ditemukan.</div></td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $employees->links() }}</div>
    <p class="employee-status-help">Akun nonaktif tidak dapat login atau melakukan presensi. Riwayat presensi dan data kepegawaian tetap tersimpan, dan akun dapat diaktifkan kembali.</p>
</section>
@endsection
