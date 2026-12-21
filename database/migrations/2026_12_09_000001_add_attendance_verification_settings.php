<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->boolean('verify_face')->default(true);
            $table->boolean('verify_geolocation')->default(true);
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('check_in_latitude', 10, 7)->nullable()->change();
            $table->decimal('check_in_longitude', 10, 7)->nullable()->change();
            $table->unsignedInteger('check_in_distance')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('institution_settings', fn (Blueprint $table) => $table->dropColumn(['verify_face', 'verify_geolocation']));
        // Koordinat tetap nullable agar riwayat tanpa verifikasi lokasi tidak rusak.
    }
};
