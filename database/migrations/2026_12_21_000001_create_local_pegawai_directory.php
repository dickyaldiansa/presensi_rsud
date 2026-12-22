<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan_kelompok', function (Blueprint $table) {
            $table->id();
            $table->string('jabatan')->unique();
            $table->foreignId('employee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('no_reg')->nullable()->unique();
            $table->string('nama');
            $table->string('no_ktp', 32)->nullable()->unique();
            $table->boolean('ktp_valid')->default(false);
            $table->string('status_pegawai')->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('pendidikan')->nullable();
            $table->string('jabatan');
            $table->foreignId('employee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('tmt')->nullable();
            $table->unsignedBigInteger('gaji')->default(0);
            $table->text('alamat')->nullable();
            $table->string('no_hp', 100)->nullable();
            $table->string('email')->nullable();
            $table->text('keterangan')->nullable();
            $table->json('data_sumber')->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->nullable()->unique()->constrained('pegawai')->restrictOnDelete();
            $table->boolean('uses_default_password')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pegawai_id');
            $table->dropColumn('uses_default_password');
        });
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('jabatan_kelompok');
    }
};
