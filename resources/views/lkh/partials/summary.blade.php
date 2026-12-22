<div class="lkh-summary" aria-label="Ringkasan pengajuan LKH">
    @foreach(\App\Models\LkhReport::STATUSES as $status => $label)
        <article class="lkh-summary-item {{ $status }}">
            <span>{{ $label }}</span>
            <strong>{{ $counts[$status] ?? 0 }} <small>LKH</small></strong>
        </article>
    @endforeach
</div>
