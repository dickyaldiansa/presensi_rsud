@extends('layouts.app')
@section('title', 'Pendaftaran Pegawai')
@section('heading', 'Pendaftaran pegawai')
@section('content')
<section class="panel registration-review-panel registration-review-standalone">
    <header class="review-panel-head">
        <div>
            <span class="eyebrow">PERLU PERSETUJUAN</span>
            <h3>Pendaftaran masuk</h3>
            <p>Periksa data calon pegawai sebelum mengaktifkan akunnya.</p>
        </div>
        <div class="registration-head-actions">
            <button type="button" data-copy="{{ route('employee-register') }}">Salin halaman registrasi</button>
            <span class="pending-total"><b>{{ $registrations->where('account_status', 'pending')->count() }}</b> menunggu</span>
        </div>
    </header>

    <div class="registration-review-list">
        @forelse($registrations as $registration)
        <article class="registration-review-card {{ $registration->account_status }}">
            <div class="registration-person">
                <span>{{ strtoupper(substr($registration->name, 0, 1)) }}</span>
                <div>
                    <strong>{{ $registration->name }}</strong>
                    <small>{{ $registration->employee_id }} · {{ $registration->email }}</small>
                    <small>{{ $registration->position }} · {{ $registration->department }}</small>
                </div>
                <b>{{ $registration->account_status === 'pending' ? 'Menunggu' : 'Ditolak' }}</b>
            </div>
            <div class="registration-meta"><span>Dikirim {{ $registration->created_at->diffForHumans() }}</span><span>{{ $registration->hasVerifiedEmail() ? 'Email terverifikasi' : 'Email belum terverifikasi' }}</span></div>
            @if($registration->account_status === 'pending')
            <form method="post" action="{{ route('admin.registrations.approve', $registration) }}" class="registration-approval-form">@csrf @method('put')
                <label>Kategori tenaga<select class="category-select" name="employee_category_id" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
                <label>Lokasi kerja<select name="office_id" required><option value="">Pilih lokasi</option>@foreach($offices as $office)<option value="{{ $office->id }}">{{ $office->name }}</option>@endforeach</select></label>
                <label>Shift<select class="shift-select" name="shift_id" required><option value="">Pilih kategori dahulu</option>@foreach($shifts as $shift)<option data-category="{{ $shift->employee_category_id }}" value="{{ $shift->id }}">{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})</option>@endforeach</select></label>
                <button class="btn primary" type="submit">Setujui & Aktifkan</button>
            </form>
            <form method="post" action="{{ route('admin.registrations.reject', $registration) }}" class="registration-reject-form">@csrf @method('put')
                <input name="review_notes" required minlength="5" maxlength="500" placeholder="Tuliskan alasan jika pendaftaran ditolak">
                <button type="submit">Tolak pendaftaran</button>
            </form>
            @else
            <div class="registration-rejected-note"><strong>Alasan penolakan</strong><p>{{ $registration->employment_review_notes }}</p><small>Ditinjau {{ $registration->employment_reviewed_at?->diffForHumans() }}</small></div>
            @endif
        </article>
        @empty
        <div class="registration-review-empty">
            <span>＋</span>
            <h4>Belum ada pendaftaran</h4>
            <p>Calon pegawai yang mengisi halaman registrasi akan muncul di sini untuk Anda tinjau.</p>
            <button type="button" data-copy="{{ route('employee-register') }}">Salin halaman registrasi</button>
        </div>
        @endforelse
    </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/shift-filter.js') }}"></script>
<script>
document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', async function () {
        await navigator.clipboard.writeText(button.dataset.copy);
        const original = button.textContent;
        button.textContent = '✓ Tersalin';
        button.classList.add('copied');
        setTimeout(function () { button.textContent = original; button.classList.remove('copied'); }, 1600);
    });
});
</script>
@endpush
