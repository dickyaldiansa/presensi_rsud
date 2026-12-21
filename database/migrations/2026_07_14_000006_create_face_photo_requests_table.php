<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_photo_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        $now = now();
        DB::table('users')->where('is_admin', false)->whereNotNull('avatar')->orderBy('id')->each(function ($user) use ($now) {
            DB::table('face_photo_requests')->insert([
                'user_id' => $user->id,
                'photo_path' => $user->avatar,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
        DB::table('users')->where('is_admin', false)->update(['avatar' => null, 'profile_photo_verified_at' => null]);
    }

    public function down(): void
    {
        Schema::dropIfExists('face_photo_requests');
    }
};
