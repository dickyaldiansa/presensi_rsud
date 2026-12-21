<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::table('users', fn (Blueprint $table) => $table->foreignId('employee_category_id')->nullable()->after('position')->constrained()->nullOnDelete());
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->foreignId('employee_category_id')->nullable()->after('name')->constrained()->nullOnDelete();
            $table->unique(['employee_category_id', 'name']);
        });

        $now = now();
        foreach (['Pegawai', 'Perawat', 'Dokter', 'Bidan', 'Tenaga Kesehatan Lain', 'Non Medis'] as $name) {
            DB::table('employee_categories')->insert(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
        }
        $default = DB::table('employee_categories')->where('name', 'Pegawai')->value('id');
        DB::table('users')->update(['employee_category_id' => $default]);
        DB::table('shifts')->update(['employee_category_id' => $default]);
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropUnique(['employee_category_id', 'name']);
            $table->dropConstrainedForeignId('employee_category_id');
            $table->unique('name');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('employee_category_id'));
        Schema::dropIfExists('employee_categories');
    }
};
