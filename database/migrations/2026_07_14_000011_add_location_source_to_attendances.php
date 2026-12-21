<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('check_in_location_source', 30)->default('gps')->after('check_in_distance');
            $table->string('check_out_location_source', 30)->nullable()->after('check_out_distance');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $table) => $table->dropColumn(['check_in_location_source', 'check_out_location_source']));
    }
};
