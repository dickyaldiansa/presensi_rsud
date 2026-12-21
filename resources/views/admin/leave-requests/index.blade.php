@extends('layouts.app')
@section('title', 'Persetujuan Cuti & Izin')
@section('heading', 'Persetujuan cuti dan izin')
@section('content')
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">ADMINISTRATOR</span><h3>Daftar pengajuan pegawai</h3></div></div>
    <form class="leave-admin-filter" method="get"><select name="type"><option value="">Semua jenis</option><option value="leave" @selected(request('type')==='leave')>Cuti</option><option value="permission" @selected(request('type')==='permission')>Surat izin</option></select><select name="status"><option value="">Semua status</option><option value="pending" @selected(request('status')==='pending')>Menunggu</option><option value="approved" @selected(request('status')==='approved')>Disetujui</option><option value="rejected" @selected(request('status')==='rejected')>Ditolak</option><option value="cancelled" @selected(request('status')==='cancelled')>Dibatalkan</option></select><button class="btn secondary">Terapkan</button></form>
    <div class="admin-leave-list">
    @forelse($requests as $item)
        <article>
            <div class="admin-leave-main"><div class="employee-cell"><span class="employee-mini-avatar">{{ strtoupper(substr($item->user->name,0,1)) }}</span><span><strong>{{ $item->user->name }}</strong><small>{{ $item->user->employee_id }} · {{ $item->user->employeeCategory?->name ?? 'Pegawai' }}</small></span></div><div><span class="leave-type {{ $item->type }}">{{ $item->category_label }}</span><h4>{{ $item->start_date->format('d M Y') }} – {{ $item->end_date->format('d M Y') }} <small>({{ $item->duration_days }} hari)</small></h4><p>{{ $item->reason }}</p><div class="admin-leave-details">@if($item->contact_phone)<span><b>Kontak</b>{{ $item->contact_phone }}</span>@endif @if($item->address_during_leave)<span><b>Alamat selama cuti</b>{{ $item->address_during_leave }}</span>@endif @if($item->handover_notes)<span><b>Pelimpahan pekerjaan</b>{{ $item->handover_notes }}</span>@endif</div>@if($item->attachment_path)<a class="document-link" href="{{ route('leave-requests.document',$item) }}">▤ Buka {{ $item->attachment_original_name }}</a>@endif</div><span class="leave-status {{ $item->status }}">{{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'][$item->status] ?? $item->status }}</span></div>
            @if($item->status==='pending')<div class="admin-leave-actions"><form method="post" action="{{ route('admin.leave-requests.reject',$item) }}">@csrf @method('PUT')<input name="review_notes" maxlength="500" placeholder="Alasan penolakan" required><button class="btn danger">Tolak</button></form><form method="post" action="{{ route('admin.leave-requests.approve',$item) }}" onsubmit="return confirm('Setujui pengajuan ini?')">@csrf @method('PUT')<button class="btn primary">✓ Setujui</button></form></div>@elseif($item->review_notes)<div class="review-note"><strong>Catatan:</strong> {{ $item->review_notes }}</div>@endif
        </article>
    @empty<div class="empty-state">Tidak ada pengajuan pada filter ini.</div>@endforelse
    </div><div class="pagination">{{ $requests->links() }}</div>
</section>
@endsection
