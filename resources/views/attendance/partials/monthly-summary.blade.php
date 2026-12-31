<div class="monthly-stats" aria-label="Ringkasan presensi bulanan">
    <div><span>Hadir</span><strong>{{ $report['summary']['present'] }} <small>hari</small></strong></div>
    <div><span>Terlambat datang</span><strong>{{ $report['summary']['late_count'] }} <small>kali</small></strong></div>
    <div><span>Menit terlambat datang</span><strong>{{ $report['summary']['late_minutes'] }} <small>menit</small></strong></div>
    <div><span>Cuti disetujui</span><strong>{{ $report['summary']['leave'] }} <small>hari</small></strong></div>
    <div><span>Izin disetujui</span><strong>{{ $report['summary']['permission'] }} <small>hari</small></strong></div>
    <div><span>Belum presensi pulang</span><strong>{{ $report['summary']['incomplete'] }} <small>hari</small></strong></div>
    <div><span>Pulang cepat</span><strong>{{ $report['summary']['early_leave_count'] }} <small>kali</small></strong></div>
    <div><span>Menit pulang cepat</span><strong>{{ $report['summary']['early_leave_minutes'] }} <small>menit</small></strong></div>
    <div><span>Akumulasi</span><strong>{{ $report['summary']['total_minutes'] }} <small>menit</small></strong></div>
</div>
