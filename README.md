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
