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

Pegawai hasil impor dapat masuk menggunakan NIK dan kata sandi awal `password`. Ganti kata sandi awal sebelum aplikasi digunakan di produksi.

## Impor database SIK lama

Halaman **Data Pegawai** dapat membaca langsung seluruh pegawai yang terdaftar pada
`barcode` dengan mengaktifkan `SIK_EMPLOYEE_DIRECTORY=true` di `.env`. Atur koneksi
`LEGACY_DB_HOST`, `LEGACY_DB_PORT`, `LEGACY_DB_DATABASE`, `LEGACY_DB_USERNAME`, dan
`LEGACY_DB_PASSWORD` sesuai server SIK, lalu jalankan `php artisan config:clear`.
Data dibaca melalui `barcode.id = pegawai.id`, dengan nama departemen dari
`departemen`. Pencarian dan paginasi dilakukan pada database SIK.

Akun presensi dicocokkan melalui `pegawai.nik = users.employee_id` untuk menampilkan
shift, kategori, dan foto wajah serta tautan edit akun. Pegawai tanpa akun lokal
ditandai **Belum memiliki akun presensi**. Halaman ini tidak membuat akun otomatis
atau menulis ke database SIK. Jika SIK tidak tersedia, halaman menampilkan pesan
koneksi gagal. Nonaktifkan opsi tersebut untuk kembali ke daftar akun lokal.

Untuk membuat ulang seluruh akun pegawai dari sumber barcode, periksa dengan
`php artisan employees:rebuild-from-sik`. Tambahkan `--execute --password=...`
untuk menjalankan penghapusan akun pegawai lama beserta data terkait dan berkas
foto lama, lalu membuat akun baru. Administrator dipertahankan. Semua pegawai
yang mempunyai barcode dimasukkan, termasuk status SIK nonaktif. Akun baru memakai
NIK SIK dan email internal `sik-{id}@pegawai.rsud.local`; kategori awal Pegawai,
kantor aktif pertama, shift belum ditetapkan, dan foto wajah kosong. Pegawai memilih
shift sesuai kategorinya saat presensi masuk. Foto baru diperlukan hanya jika
verifikasi wajah aktif. Perintah dibatalkan jika identitas
sumber tidak valid atau ada slip gaji terkait akun lama.

Atur `LEGACY_DB_*` di `.env`, lalu jalankan:

```bash
php artisan attendance:import-legacy
```

Perintah ini hanya membaca tabel SIK dan dapat dijalankan ulang dengan aman. Pegawai aktif, shift, identitas instansi, dan riwayat presensi dipindahkan ke database Laravel.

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

Aplikasi lama disimpan di folder `legacy/` agar tetap dapat dijadikan referensi saat impor data lama.
