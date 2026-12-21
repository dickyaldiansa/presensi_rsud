<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status', 20)->default('active')->after('is_admin')->index();
            $table->foreignId('invitation_code_id')->nullable()->after('account_status')->constrained('invitation_codes')->nullOnDelete();
            $table->foreignId('employment_reviewed_by')->nullable()->after('invitation_code_id')->constrained('users')->nullOnDelete();
            $table->timestamp('employment_reviewed_at')->nullable()->after('employment_reviewed_by');
            $table->text('employment_review_notes')->nullable()->after('employment_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employment_reviewed_by');
            $table->dropConstrainedForeignId('invitation_code_id');
            $table->dropColumn(['account_status', 'employment_reviewed_at', 'employment_review_notes']);
        });
        Schema::dropIfExists('invitation_codes');
    }
};
