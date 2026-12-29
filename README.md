# Hadirku — Presensi Kamera & GPS

Aplikasi presensi single-tenant untuk satu instansi berbasis Laravel 12. Aplikasi mendukung banyak akun pegawai dan satu atau beberapa administrator, dengan seluruh data berada dalam satu instansi.

## Menjalankan

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka alamat folder proyek melalui Apache Laragon. Tidak perlu menjalankan `php artisan serve`.

Akun administrator awal: `admin@example.com` / `Admin12345`. Nilainya dapat diubah melalui `INSTITUTION_ADMIN_EMAIL` dan `INSTITUTION_ADMIN_PASSWORD` sebelum menjalankan seeder. Ganti kata sandi akun awal sebelum penggunaan produksi.

Identitas instansi diatur melalui menu **Profil**. Administrator mengatur lokasi kerja, shift, kategori tenaga, dan pegawai dari panel admin.

Pegawai dapat masuk menggunakan email atau ID pegawai. Karena aplikasi hanya untuk satu instansi, ID pegawai unik secara global.

Pegawai dapat dibuat langsung oleh administrator atau mendaftar menggunakan kode undangan instansi. Tidak ada registrasi instansi baru.

Pegawai hasil impor dapat masuk menggunakan NIK/KTP dan kata sandi awal `presensi`. Ganti kata sandi awal sebelum aplikasi digunakan di produksi.

## Sumber resmi pegawai lokal

Aplikasi berdiri sendiri menggunakan database presensi_rsud, tanpa koneksi SIK.
Data Excel resmi disimpan di tabel pegawai; akun users terhubung melalui pegawai_id.
Username pegawai adalah NIK/KTP yang tercatat dan password awal `presensi`.
Notifikasi mengganti password tidak menghalangi presensi.

Periksa Excel: `php artisan employees:import-xlsx "path.xlsx" --dry-run`.
Impor pertama: `php artisan employees:import-xlsx "path.xlsx"`.
Penggantian resmi: tambahkan `--replace`. Perintah mencadangkan seluruh database
ke storage/app/private/backups dan mengarsipkan Excel di storage/app/private/imports.
Administrator, lokasi, master shift, dan pengaturan dipertahankan. Akun pegawai lama
beserta data terkait diganti; berkas foto lama tetap tersedia untuk pemulihan.
Penggantian dibatalkan bila terdapat slip gaji lama. Impor ulang tidak boleh dipakai
untuk pembaruan rutin karena mengganti akun dan password.

NIK dengan panjang salah tetap dapat digunakan untuk login sementara dan ditandai untuk koreksi.
Akun tanpa NIK tetap belum aktif.
Admin memperbaikinya melalui Data Pegawai. Apostrof penanda teks Excel dibuang;
digit tidak ditambah, dipotong, atau ditebak. Nilai asli tersimpan di data_sumber.
Pemetaan jabatan ke kelompok di Pengaturan Shift dapat dikoreksi administrator.
Shift dipilih saat masuk dan dikunci sampai pulang, termasuk shift malam.
EMPLOYEE_OFFICIAL_ONLY=true menutup pendaftaran mandiri; admin mengelola sumber resmi.

## Verifikasi wajah

Administrator dapat mengatur **Verifikasi wajah** dan **Verifikasi geolocation**
di menu **Profil**, bagian **Pengaturan presensi → Metode verifikasi**, lalu
menekan **Simpan Profil**. Kedua pemeriksaan aktif secara bawaan. Jika verifikasi
wajah dimatikan, kamera, swafoto, pengajuan foto, dan persetujuan foto tidak
diperlukan. Browser tidak meminta izin kamera, dan kolom foto/hasil pencocokan
di presensi baru disimpan sebagai null. Jika geolocation dimatikan, browser tidak meminta GPS dan riwayat
ditandai **Tidak diverifikasi**, tanpa koordinat. Pengaturan berlaku untuk seluruh
pegawai dan diperiksa kembali oleh server saat presensi masuk maupun pulang.

Pegawai memilih shift saat presensi masuk, dari daftar shift yang sesuai kategori
pegawai. Shift bawaan akun dapat menjadi pilihan awal. Server memvalidasi pilihan
tersebut dan menyimpannya pada presensi, tanpa mengubah shift bawaan akun. Setelah
presensi masuk, shift dikunci untuk presensi pulang dan menentukan perhitungan
keterlambatan. Shift malam yang berakhir setelah tengah malam tetap menggunakan
catatan presensi masuk hari sebelumnya. Jika lokasi kerja atau pilihan shift
belum tersedia, halaman menampilkan petunjuk pengaturan untuk administrator.

Pegawai mengunggah satu foto referensi melalui menu **Profil & Wajah**. Saat presensi, model face-api.js lokal mendeteksi satu wajah dan membandingkan descriptor swafoto terhadap foto profil. Presensi diterima jika jarak descriptor maksimal `0.52`; nilai verifikasi masuk dan pulang disimpan pada tabel `attendances`.

Model berjalan di browser dan tidak mengirim data wajah ke layanan eksternal. Akses kamera dari komputer/ponsel lain tetap memerlukan HTTPS karena pembatasan keamanan browser.

## Rekap presensi bulanan

Administrator membuka menu **Rekap Bulanan**, atau tab **Rekap bulanan** pada
Laporan Presensi. Filter bulan (termasuk tahun), unit, dan pegawai berlaku untuk
tabel, Excel, serta halaman cetak. Klik nama pegawai untuk melihat satu baris
per tanggal dalam bulan tersebut. Tautan **Presensi** pada Data Pegawai membuka
detail bulan berjalan.

Pegawai membuka **Riwayat Presensi** untuk melihat ringkasan bulan berjalan dan
daftar bulan. Pegawai hanya dapat membuka detail dan ekspor miliknya sendiri.
Unduhan Excel berupa `.xlsx` dengan NIK disimpan sebagai teks agar angka nol awal
tidak hilang. Tombol **Cetak / Simpan PDF** membuka halaman cetak; pilih
**Simpan sebagai PDF** pada dialog browser.

Hari hadir mencakup hari terlambat. Keterlambatan memakai nilai menit yang telah
disimpan saat presensi. Ringkasan bulan berjalan dihitung sampai hari ini;
tanggal mendatang ditampilkan sebagai belum berlangsung. Cuti/izin hanya memakai
pengajuan disetujui, dibatasi pada periode bulan dan tanggal yang sudah berlangsung,
serta dihitung per tanggal kalender, termasuk akhir pekan. Pengajuan bertumpuk tidak
menggandakan hitungan hari; cuti diprioritaskan atas izin. Jika ada presensi pada
tanggal cuti/izin, tanggal tersebut dihitung hadir dan diberi catatan untuk diperiksa.

Tanggal tanpa catatan ditandai **Belum ada data**, bukan tanpa keterangan.
Sabtu/Minggu tidak otomatis libur. Tanpa jadwal kerja per tanggal, laporan ini
belum menghitung mangkir atau pulang cepat. **Belum presensi pulang** menghitung
catatan masuk tanpa jam pulang; ini juga dapat mencakup pegawai yang masih bekerja.

## Pengaturan lokasi kerja

Ubah `latitude`, `longitude`, dan `radius_meters` pada tabel `offices`. Browser hanya mengizinkan kamera/GPS pada HTTPS atau localhost. Untuk smartphone di jaringan lokal, aktifkan HTTPS pada virtual host Laragon.

Folder arsip aplikasi lama tidak digunakan oleh aplikasi presensi.

## Lembar Kerja Harian (LKH)

Menu LKH tersedia pada sidebar dan navigasi seluler pegawai. Pengajuan berisi tanggal
harian, keterangan pekerjaan, dan satu dokumen PDF/DOC/DOCX maksimal 10 MB. Setiap
pegawai hanya memiliki satu pengajuan per tanggal, tanpa menghalangi presensi.

Administrator memeriksa melalui Persetujuan LKH, dengan filter nama/NIK, bulan, dan
status. Jumlah pengajuan menunggu ditampilkan di sidebar dan dashboard admin.
Persetujuan menyimpan nama pemeriksa serta waktunya dan mengunci pengajuan.
Permintaan perbaikan wajib memiliki catatan. Pegawai mengirim versi baru melalui
detail LKH; semua dokumen, keterangan, dan keputusan versi lama tetap tersimpan.
Pemeriksaan admin dikaitkan ke versi tertentu untuk mencegah persetujuan halaman lama.

Tabel `lkh_reports` menyimpan pengajuan per tanggal dan `lkh_revisions` menyimpan
riwayatnya. Jalankan `php artisan migrate --force` setelah pembaruan. Dokumen berada
di disk privat `storage/app/private/lkh-documents`, hanya diakses pemilik dan admin
melalui route terautentikasi. PDF dapat dibuka di browser; Word diunduh.

## Biodata dan berkas kepegawaian

Menu Biodata & Berkas tersedia di bagian Akun dan melalui Profil Saya pada ponsel.
Data identitas bersumber dari tabel pegawai yang sudah ada. Pegawai dapat langsung
memperbarui alamat, nomor HP, dan email kontak. Tombol Edit Data pada biodata juga
mengizinkan perubahan nama, NIK, tempat/tanggal lahir, dan pendidikan. Nama dan NIK
disinkronkan dengan akun login dalam satu transaksi; NIK baru harus unik dan 16 digit.
NIK lama 15/17 digit tetap boleh dipertahankan sampai koreksi tersedia. Perubahan NIK
tidak mengganti kata sandi. Pengaturan kerja tetap dikelola administrator melalui
Edit Pegawai. Email kontak terpisah dari email akun login.

Jenis berkas: KTP, ijazah, transkrip nilai, pas foto, dan berkas lainnya. Format
PDF/JPG/PNG maksimal 10 MB, tanpa verifikasi administrator. KTP dan pas foto masing-masing
satu berkas; ijazah, transkrip, dan lainnya mendukung beberapa dokumen. Penggantian
langsung aktif; salinan lama dibersihkan sesudah transaksi pengganti berhasil.
Status hanya Belum Diunggah atau Sudah Diunggah dan tidak menghalangi presensi.

Jalankan migrasi untuk tabel employee_documents. Dokumen disimpan pada disk privat
storage/app/private/employee-documents. Hanya pemilik dan admin yang dapat membuka
atau mengunduhnya melalui route terautentikasi. Admin mengakses setiap biodata dan
berkas dari Data Pegawai, tanpa tombol persetujuan atau perubahan dokumen pegawai.

## Koreksi lupa absen

Menu **Koreksi Presensi** tersedia untuk pegawai dan administrator. Pegawai memilih
tanggal, jenis kelupaan (masuk, pulang, atau keduanya), waktu sebenarnya, alasan,
dan bukti opsional PDF/JPG/PNG maksimal 5 MB. Tanpa catatan masuk, shift wajib dipilih.
Jika sudah ada presensi, shift awal tetap digunakan. Jam pulang bisa melewati tengah
malam, maksimal 24 jam setelah masuk. Waktu di masa depan tidak diterima.

Pengajuan menunggu tidak mengubah presensi. Administrator menyetujui atau menolak
dengan alasan; pegawai dapat membatalkan pengajuan yang masih menunggu. Persetujuan
memperbarui rekap dan menghitung ulang keterlambatan. Data awal, hasil koreksi,
pemeriksa, waktu pemeriksaan, dan aktivitas tersimpan. Jika presensi berubah sejak
pengajuan, persetujuan diblokir agar tidak menimpa catatan baru. Bukti disimpan di
disk privat dan hanya dapat diunduh pemilik atau administrator.

Jalankan `php artisan migrate` untuk membuat tabel `attendance_corrections`.
Uji alur dengan `php artisan test --filter=AttendanceCorrectionTest`.

## Pemeriksaan radius lokasi

Saat geolocation aktif, server memeriksa radius untuk masuk dan pulang. Browser
juga mengunci tombol jika GPS berada di luar radius atau akurasinya lebih buruk
dari 150 meter, dan terus memantau perubahan lokasi selama halaman terbuka.
Gunakan HTTPS agar browser dapat mengakses GPS.

`ALLOW_HTTP_OFFICE_NETWORK=false` mewajibkan GPS. Jika opsi cadangan jaringan
diaktifkan secara sengaja, `OFFICE_NETWORKS` harus berisi jaringan kantor yang
sebenarnya: opsi ini memverifikasi jaringan, bukan jarak GPS. Loopback dan akses
melalui proxy/tunnel tidak boleh menggunakan cadangan jaringan. Jangan memasukkan
alamat lokal server sebagai bukti perangkat pegawai berada di kantor.

Uji dengan `php artisan test --filter=AttendanceLocationSecurityTest` dan
`node --test tests/JavaScript/attendance-location.test.mjs`.
