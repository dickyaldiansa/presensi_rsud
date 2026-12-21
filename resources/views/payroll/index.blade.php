@extends('layouts.app')
@section('title', 'Slip Gaji')
@section('heading', 'Slip gaji saya')
@section('content')
<section class="panel payroll-panel"><div class="panel-head"><div><span class="eyebrow">PAYROLL</span><h3>Riwayat slip gaji</h3></div></div><div class="slip-grid">@forelse($items as $item)<a class="slip-card" href="{{ route('payroll.show', $item) }}"><span>{{ $item->period->period_start->translatedFormat('d M') }} – {{ $item->period->period_end->translatedFormat('d M Y') }}</span><strong>Rp {{ number_format($item->net_salary,0,',','.') }}</strong><small>Gaji kotor Rp {{ number_format($item->gross_salary,0,',','.') }} · Lihat rincian →</small></a>@empty<div class="empty-state">Belum ada slip gaji yang telah difinalisasi.</div>@endforelse</div><div class="pagination">{{ $items->links() }}</div></section>
@endsection
