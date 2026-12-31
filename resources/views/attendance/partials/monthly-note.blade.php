<div class="monthly-note" role="note">
    <strong>Dasar perhitungan</strong>
    <p>Ringkasan dihitung sampai {{ $period['cutoff']->translatedFormat('d F Y') }}. Tanggal mendatang tidak dihitung sebagai ketidakhadiran. Sabtu dan Minggu tidak otomatis dianggap libur.</p>
    <p>Cuti dan izin dihitung per tanggal kalender yang sudah berlangsung, hanya dari pengajuan disetujui. Tanggal tanpa catatan diberi status <b>Belum ada data</b>, bukan tanpa keterangan, karena jadwal kerja per tanggal belum tersedia. Jika ada presensi dan cuti/izin pada tanggal yang sama, tanggal tersebut dihitung hadir dan ditandai untuk diperiksa.</p>
    <p>Akumulasi = menit terlambat datang + menit pulang cepat. Pulang cepat dihitung berdasarkan jadwal shift saat ini, termasuk shift lintas hari. Presensi tanpa jam pulang atau tanpa jadwal shift belum dihitung pulang cepat.</p>
</div>
