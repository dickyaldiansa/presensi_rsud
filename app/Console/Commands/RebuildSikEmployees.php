<?php

namespace App\Console\Commands;

use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\User;
use App\Services\SikEmployeeDirectory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RebuildSikEmployees extends Command
{
    protected $signature = 'employees:rebuild-from-sik {--execute : Hapus pegawai lama dan buat ulang} {--password= : Kata sandi awal akun baru}';

    protected $description = 'Buat ulang akun pegawai dari barcode SIK; administrator dipertahankan. Tanpa --execute hanya memeriksa sumber.';

    public function handle(SikEmployeeDirectory $directory): int
    {
        // Sumber harus terbaca dan lengkap sebelum menyentuh data lokal.
        $source = $directory->query()->orderBy('p.id')->get();
        $niks = $source->map(fn ($row) => trim((string) $row->nik));
        if ($source->isEmpty() || $niks->contains('') || $niks->unique()->count() !== $source->count()
            || $source->contains(fn ($row) => trim((string) $row->nama) === '' || $row->nama === '-')) {
            $this->error('Sumber kosong atau identitas pegawai tidak valid/duplikat. Data lokal belum diubah.');

            return self::FAILURE;
        }
        $emails = $source->map(fn ($row) => 'sik-'.$row->id.'@pegawai.rsud.local');
        if (User::where('is_admin', true)->where(fn ($q) => $q->whereIn('employee_id', $niks)->orWhereIn('email', $emails))->exists()) {
            $this->error('Identitas sumber bertabrakan dengan akun administrator. Data lokal belum diubah.');

            return self::FAILURE;
        }
        $this->info('Sumber SIK: '.$source->count().' pegawai. Akun pegawai lama: '.User::where('is_admin', false)->count().'.');
        if (! $this->option('execute')) {
            return self::SUCCESS;
        }
        $password = (string) $this->option('password');
        if (strlen($password) < 8) {
            $this->error('Isi --password dengan kata sandi awal minimal 8 karakter.');

            return self::FAILURE;
        }
        $passwordHash = Hash::make($password);
        $disk = Storage::disk('public');
        $files = DB::transaction(function () use ($source, $passwordHash, $disk) {
            $old = User::where('is_admin', false)->lockForUpdate()->get();
            $ids = $old->pluck('id');
            // Slip gaji membutuhkan keputusan tersendiri dan tidak dihapus diam-diam.
            if (DB::table('payroll_items')->whereIn('user_id', $ids)->exists()) {
                throw new RuntimeException('Ada slip gaji terkait pegawai lama. Penggantian dibatalkan tanpa mengubah data.');
            }
            $photos = $old->pluck('avatar')
                ->merge(DB::table('attendances')->whereIn('user_id', $ids)->pluck('check_in_photo'))
                ->merge(DB::table('attendances')->whereIn('user_id', $ids)->pluck('check_out_photo'))
                ->merge(DB::table('face_photo_requests')->whereIn('user_id', $ids)->pluck('photo_path'));
            // Bersihkan pula berkas foto lama yang sudah tidak mempunyai baris database.
            $photos = $photos->merge($disk->allFiles('face-requests'))->merge($disk->allFiles('attendance'));
            $protected = User::where('is_admin', true)->pluck('avatar')
                ->merge(DB::table('attendances')->whereNotIn('user_id', $ids)->pluck('check_in_photo'))
                ->merge(DB::table('attendances')->whereNotIn('user_id', $ids)->pluck('check_out_photo'))
                ->merge(DB::table('face_photo_requests')->whereNotIn('user_id', $ids)->pluck('photo_path'));
            $photos = $photos->filter()->unique()->diff($protected)->values();
            DB::table('sessions')->whereIn('user_id', $ids)->delete();
            DB::table('password_reset_tokens')->whereIn('email', $old->pluck('email'))->delete();
            // FK menghapus presensi, pengajuan foto, dan data terkait akun lama.
            User::whereIn('id', $ids)->delete();
            $category = EmployeeCategory::firstOrCreate(['name' => 'Pegawai']);
            $officeId = Office::where('is_active', true)->orderBy('id')->value('id');
            foreach ($source as $row) {
                User::create([
                    'employee_id' => trim((string) $row->nik), 'name' => $row->nama,
                    'email' => 'sik-'.$row->id.'@pegawai.rsud.local', 'password' => $passwordHash,
                    'department' => $row->nama_departemen ?: $row->departemen,
                    'position' => $row->jbtn, 'employee_category_id' => $category->id,
                    'office_id' => $officeId, 'shift_id' => null, 'is_admin' => false, 'account_status' => 'active',
                ]);
            }

            return $photos;
        });
        $root = str_replace('\\', '/', (string) realpath($disk->path(''))).'/';
        $deleted = 0;
        $failed = 0;
        foreach ($files as $path) {
            $resolved = realpath($disk->path($path));
            if ($resolved === false) {
                continue;
            }
            // Pastikan target teresolusi di dalam storage publik sebelum menghapus berkas.
            if (! str_starts_with(str_replace('\\', '/', $resolved), $root) || ! is_file($resolved)) {
                $failed++;

                continue;
            }
            if ($disk->delete($path)) {
                $deleted++;
            } else {
                $failed++;
            }
        }
        $this->info('Selesai: '.$source->count().' akun baru, '.$deleted.' berkas foto lama dihapus. Administrator dipertahankan.');
        $this->info('Login menggunakan NIK SIK. Shift dan foto wajah harus diatur ulang.');
        if ($failed) {
            $this->error($failed.' berkas belum dapat dihapus; periksa izin dan lokasi storage.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
