@extends('layouts.app')
@section('title', 'Payroll')
@section('heading', 'Payroll pegawai')
@section('content')
<div class="payroll-stack">
    <section class="panel payroll-panel">
        <div class="panel-head">
            <div><span class="eyebrow">PERIODE GAJI</span><h3>Buat dan tinjau payroll</h3></div>
            <form class="period-picker" method="get"><select name="period_id" onchange="this.form.submit()"><option value="">Pilih periode</option>@foreach($periods as $period)<option value="{{ $period->id }}" @selected($selectedPeriod?->id === $period->id)>{{ $period->period_start->translatedFormat('d M Y') }} – {{ $period->period_end->translatedFormat('d M Y') }} ({{ $period->status === 'finalized' ? 'Final' : 'Draft' }})</option>@endforeach</select></form>
        </div>
        <form class="payroll-create" method="post" action="{{ route('admin.payroll.generate') }}">@csrf
            <label>Mulai periode<input type="date" name="period_start" value="{{ old('period_start', now()->startOfMonth()->toDateString()) }}" required></label>
            <label>Akhir periode<input type="date" name="period_end" value="{{ old('period_end', now()->endOfMonth()->toDateString()) }}" required></label>
            <label>Catatan<input name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="Opsional"></label>
            <button class="btn primary" type="submit">Buat Draft Payroll</button>
        </form>
        <p class="payroll-note">Draft mengambil snapshot komponen gaji aktif dan total keterlambatan dari presensi. Jam lembur serta komponen variabel diperiksa sebelum finalisasi.</p>
    </section>

    @if($selectedPeriod)
    <section class="panel payroll-panel">
        <div class="panel-head"><div><span class="eyebrow">RINCIAN PERIODE</span><h3>{{ $selectedPeriod->period_start->translatedFormat('d F Y') }} – {{ $selectedPeriod->period_end->translatedFormat('d F Y') }}</h3></div><span class="payroll-status {{ $selectedPeriod->status }}">{{ $selectedPeriod->status === 'finalized' ? 'Difinalisasi' : 'Draft' }}</span></div>
        <div class="payroll-summary">
            <article><span>Pegawai</span><strong>{{ $selectedPeriod->items->count() }}</strong></article>
            <article><span>Gaji kotor</span><strong>Rp {{ number_format($selectedPeriod->items->sum('gross_salary'), 0, ',', '.') }}</strong></article>
            <article><span>Total potongan</span><strong>Rp {{ number_format($selectedPeriod->items->sum('total_deduction'), 0, ',', '.') }}</strong></article>
            <article><span>Take home pay</span><strong>Rp {{ number_format($selectedPeriod->items->sum('net_salary'), 0, ',', '.') }}</strong></article>
        </div>
        <div class="report-table-wrap"><table class="report-table payroll-table"><thead><tr><th>Pegawai</th><th>Presensi</th><th>Gaji pokok</th><th>Tunjangan</th><th>Lembur</th><th>PPh 21</th><th>BPJS</th><th>Potongan lain</th><th>Gaji bersih</th><th></th></tr></thead><tbody>
        @forelse($selectedPeriod->items as $item)
        <tr><td><strong>{{ $item->employee_name }}</strong><small>{{ $item->employee_number }} · {{ $item->department }}</small></td><td>{{ $item->attendance_days }} hari<small>{{ $item->late_minutes }} menit terlambat</small></td><td>Rp {{ number_format($item->base_salary,0,',','.') }}</td><td>Rp {{ number_format($item->fixed_allowance + $item->variable_allowance,0,',','.') }}</td><td>Rp {{ number_format($item->overtime_pay,0,',','.') }}<small>{{ $item->overtime_hours }} jam</small></td><td>Rp {{ number_format($item->pph21_deduction,0,',','.') }}</td><td>Rp {{ number_format($item->bpjs_health_deduction + $item->bpjs_employment_deduction,0,',','.') }}</td><td>Rp {{ number_format($item->late_deduction + $item->other_deduction,0,',','.') }}</td><td><strong>Rp {{ number_format($item->net_salary,0,',','.') }}</strong></td><td>@if($selectedPeriod->status === 'draft')<button class="table-action" type="button" onclick="document.getElementById('payroll-item-{{ $item->id }}').showModal()">Ubah</button>@else<span class="payroll-locked">Terkunci</span>@endif</td></tr>
        @empty<tr><td colspan="10"><div class="empty-state">Belum ada pegawai dengan profil payroll aktif.</div></td></tr>@endforelse
        </tbody></table></div>
        @if($selectedPeriod->status === 'draft' && $selectedPeriod->items->isNotEmpty())<form class="finalize-form" method="post" action="{{ route('admin.payroll.finalize', $selectedPeriod) }}" onsubmit="return confirm('Finalisasi payroll? Data tidak dapat diubah lagi dan slip akan tampil kepada pegawai.')">@csrf @method('PUT')<span>Periksa seluruh komponen sebelum mengunci periode.</span><button class="btn primary" type="submit">Finalisasi Payroll</button></form>@elseif($selectedPeriod->finalized_at)<p class="finalized-info">Difinalisasi {{ $selectedPeriod->finalized_at->translatedFormat('d F Y H:i') }} oleh {{ $selectedPeriod->finalizer?->name ?? 'Admin' }}.</p>@endif
    </section>
    @foreach($selectedPeriod->items as $item)
    @if($selectedPeriod->status === 'draft')<dialog id="payroll-item-{{ $item->id }}" class="payroll-dialog"><form method="post" action="{{ route('admin.payroll.items.update', $item) }}">@csrf @method('PUT')<div class="dialog-head"><div><span class="eyebrow">KOMPONEN VARIABEL</span><h3>{{ $item->employee_name }}</h3></div><button type="button" onclick="this.closest('dialog').close()">×</button></div><label>Jam lembur<input type="number" step="0.25" min="0" max="744" name="overtime_hours" value="{{ $item->overtime_hours }}" required></label><label>Tunjangan variabel (Rp)<input type="number" min="0" name="variable_allowance" value="{{ $item->variable_allowance }}" required></label><label>Potongan lainnya (Rp)<input type="number" min="0" name="other_deduction" value="{{ $item->other_deduction }}" required></label><label>Catatan<textarea name="notes" rows="3" maxlength="1000">{{ $item->notes }}</textarea></label><div class="dialog-actions"><button class="btn secondary" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="btn primary">Hitung & Simpan</button></div></form></dialog>@endif
    @endforeach
    @endif

    <section class="panel payroll-panel">
        <div class="panel-head"><div><span class="eyebrow">KONFIGURASI PEGAWAI</span><h3>Komponen gaji tetap</h3></div></div>
        <p class="payroll-note">Persentase PPh 21 dan BPJS merupakan parameter payroll internal. Pastikan nilainya diverifikasi petugas pajak/keuangan sebelum membuat periode.</p>
        <form method="post" action="{{ route('admin.payroll.profiles.update') }}">@csrf @method('PUT')
        <div class="report-table-wrap"><table class="report-table profile-table"><thead><tr><th>Pegawai</th><th>Gaji pokok</th><th>Tunjangan tetap</th><th>Tarif lembur/jam</th><th>PPh 21 %</th><th>BPJS Kes. %</th><th>BPJS TK %</th><th>Denda telat/menit</th><th>Potongan tetap</th></tr></thead><tbody>
        @foreach($employees as $employee) @php($profile = $employee->payrollProfile)<tr><td><strong>{{ $employee->name }}</strong><small>{{ $employee->employee_id }}</small><input type="hidden" name="profiles[{{ $employee->id }}][user_id]" value="{{ $employee->id }}"></td><td><input type="number" min="0" name="profiles[{{ $employee->id }}][base_salary]" value="{{ old('profiles.'.$employee->id.'.base_salary', $profile?->base_salary ?? 0) }}" required></td><td><input type="number" min="0" name="profiles[{{ $employee->id }}][fixed_allowance]" value="{{ old('profiles.'.$employee->id.'.fixed_allowance', $profile?->fixed_allowance ?? 0) }}" required></td><td><input type="number" min="0" name="profiles[{{ $employee->id }}][overtime_hourly_rate]" value="{{ old('profiles.'.$employee->id.'.overtime_hourly_rate', $profile?->overtime_hourly_rate ?? 0) }}" required></td><td><input type="number" step="0.01" min="0" max="100" name="profiles[{{ $employee->id }}][pph21_rate]" value="{{ old('profiles.'.$employee->id.'.pph21_rate', $profile?->pph21_rate ?? 0) }}" required></td><td><input type="number" step="0.01" min="0" max="100" name="profiles[{{ $employee->id }}][bpjs_health_rate]" value="{{ old('profiles.'.$employee->id.'.bpjs_health_rate', $profile?->bpjs_health_rate ?? 0) }}" required></td><td><input type="number" step="0.01" min="0" max="100" name="profiles[{{ $employee->id }}][bpjs_employment_rate]" value="{{ old('profiles.'.$employee->id.'.bpjs_employment_rate', $profile?->bpjs_employment_rate ?? 0) }}" required></td><td><input type="number" min="0" name="profiles[{{ $employee->id }}][late_penalty_per_minute]" value="{{ old('profiles.'.$employee->id.'.late_penalty_per_minute', $profile?->late_penalty_per_minute ?? 0) }}" required></td><td><input type="number" min="0" name="profiles[{{ $employee->id }}][recurring_deduction]" value="{{ old('profiles.'.$employee->id.'.recurring_deduction', $profile?->recurring_deduction ?? 0) }}" required></td></tr>@endforeach
        </tbody></table></div><div class="profile-save"><button class="btn primary" type="submit">Simpan Konfigurasi</button></div></form>
    </section>
</div>
@endsection
