@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('heading', 'Data pegawai')
@section('content')
<section class="panel employee-panel">
    @if($sikDirectory ?? false)
        <p class="muted">Sumber data: SIK, pegawai yang tercatat pada tabel barcode.</p>
        @if($sourceUnavailable ?? false)
            <div class="alert error" role="alert">Data pegawai SIK belum dapat dimuat. Periksa koneksi server database, port MySQL, dan izin akses. Jumlah di bawah belum menunjukkan jumlah pegawai sebenarnya.</div>
        @endif
    @endif
    <div class="panel-head"><div><span class="eyebrow">MANAJEMEN PEGAWAI</span><h3>{{ $employees->total() }} pegawai terdaftar</h3></div><a class="btn primary" href="{{ route('admin.employees.create') }}">＋ Tambah Pegawai</a></div>
    <form class="employee-search"><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIK, atau departemen..."><button class="btn secondary">Cari Pegawai</button>@if(request('search'))<a href="{{ route('admin.employees.index') }}">Reset</a>@endif</form>
    <div class="report-table-wrap"><table class="report-table employee-table"><thead><tr><th>Pegawai</th><th>NIK</th><th>Kategori</th><th>Departemen</th><th>Jabatan</th><th>Shift</th><th>Foto wajah</th><th></th></tr></thead><tbody>
    @forelse($employees as $employee)<tr><td><div class="employee-cell"><span class="employee-mini-avatar">@if($employee->avatar)<img src="{{ asset('storage/'.$employee->avatar) }}" alt="">@else{{ strtoupper(substr($employee->name,0,1)) }}@endif</span><span><strong>{{ $employee->name }}</strong><small>{{ $employee->email ?? 'Belum memiliki akun presensi' }}</small></span></div></td><td>{{ $employee->employee_id }}</td><td>{{ $employee->employeeCategory?->name ?? '—' }}</td><td>{{ $employee->department }}</td><td>{{ $employee->position }}</td><td><span class="badge neutral">@if($employee->shift){{ $employee->shift->name }} · {{ substr($employee->shift->start_time,0,5) }}–{{ substr($employee->shift->end_time,0,5) }}@else—@endif</span></td><td>@if($employee->pendingFacePhotoRequest)<span class="face-pending">Menunggu validasi</span>@elseif($employee->avatar && $employee->profile_photo_verified_at)<span class="face-ready">✓ Disetujui</span>@else<span class="face-missing">Belum disetujui</span>@endif</td><td>@if($employee->exists)<a class="table-action employee-monthly-link" href="{{ route('admin.reports.monthly.show', ['employee' => $employee->id]) }}">Presensi</a> <a class="table-action" href="{{ route('admin.employees.edit',$employee) }}">Periksa / Edit →</a>@else<span class="muted">Belum memiliki akun presensi</span>@endif</td></tr>
    @empty<tr><td colspan="8"><div class="empty-state">Pegawai tidak ditemukan.</div></td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $employees->links() }}</div>
</section>
@endsection
