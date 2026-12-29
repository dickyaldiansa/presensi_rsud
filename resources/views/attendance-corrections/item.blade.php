<article class="leave-item correction-item">
    <div class="panel-head"><strong>#{{ $item->id }} · {{ $item->attendance_date->format('d M Y') }}</strong><span class="leave-status {{ $item->status }}">{{ $item->status_label }}</span></div>
    @if($admin)<p><strong>{{ $item->user->name }}</strong> · {{ $item->user->employee_id }}</p>@endif
    <p>{{ $item->type_label }} · Shift {{ $item->shift->name }}</p>
    <p>Jam awal: masuk {{ data_get($item->original_values, 'check_in_at', '—') ?: '—' }} · pulang {{ data_get($item->original_values, 'check_out_at', '—') ?: '—' }}</p>
    <p><strong>Usulan:</strong> masuk {{ $item->requested_check_in_at?->format('d/m/Y H:i') ?? 'Tetap' }} · pulang {{ $item->requested_check_out_at?->format('d/m/Y H:i') ?? 'Tetap' }} WIB</p>
    <p>{{ $item->reason }}</p>
    @if($item->attachment_path)<p><a href="{{ route('attendance-corrections.document', $item) }}">Unduh bukti pendukung</a></p>@endif
    <small>Diajukan {{ $item->created_at->format('d/m/Y H:i') }} WIB</small>
    @if($item->reviewed_at)<p>Diperiksa {{ $item->reviewer?->name ?? 'Administrator' }} · {{ $item->reviewed_at->format('d/m/Y H:i') }} WIB</p>@endif
    @if($item->review_notes)<p><strong>Catatan admin:</strong> {{ $item->review_notes }}</p>@endif
    @if($item->status === 'pending')
        @if($admin)
        <div class="admin-leave-actions">
            <form method="post" action="{{ route('admin.attendance-corrections.reject', $item) }}">@csrf @method('PUT')<input name="review_notes" maxlength="500" placeholder="Alasan penolakan" aria-label="Alasan penolakan pengajuan {{ $item->id }}" required><button class="btn danger">Tolak</button></form>
            <form method="post" action="{{ route('admin.attendance-corrections.approve', $item) }}" onsubmit="return confirm('Setujui koreksi dan perbarui rekap presensi?')">@csrf @method('PUT')<button class="btn primary">Setujui Koreksi</button></form>
        </div>
        @else
        <form method="post" action="{{ route('attendance-corrections.destroy', $item) }}" onsubmit="return confirm('Batalkan pengajuan koreksi ini?')">@csrf @method('DELETE')<button class="btn secondary">Batalkan</button></form>
        @endif
    @endif
</article>
