<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('profile_photo_verified_at')->nullable()->after('avatar');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('check_in_face_distance', 6, 5)->nullable()->after('check_in_photo');
            $table->decimal('check_in_face_score', 5, 2)->nullable()->after('check_in_face_distance');
            $table->decimal('check_out_face_distance', 6, 5)->nullable()->after('check_out_photo');
            $table->decimal('check_out_face_score', 5, 2)->nullable()->after('check_out_face_distance');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $table) => $table->dropColumn(['check_in_face_distance', 'check_in_face_score', 'check_out_face_distance', 'check_out_face_score']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('profile_photo_verified_at'));
    }
};
