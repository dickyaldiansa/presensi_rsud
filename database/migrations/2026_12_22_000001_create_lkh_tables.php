<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lkh_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('current_revision')->default(1);
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
            $table->index(['status', 'work_date']);
        });

        Schema::create('lkh_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lkh_report_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->text('description');
            $table->string('document_path');
            $table->string('document_original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->string('status', 24)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->unique(['lkh_report_id', 'revision_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lkh_revisions');
        Schema::dropIfExists('lkh_reports');
    }
};
