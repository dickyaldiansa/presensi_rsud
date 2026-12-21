<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('base_salary')->default(0);
            $table->unsignedBigInteger('fixed_allowance')->default(0);
            $table->unsignedBigInteger('overtime_hourly_rate')->default(0);
            $table->decimal('pph21_rate', 5, 2)->default(0);
            $table->decimal('bpjs_health_rate', 5, 2)->default(0);
            $table->decimal('bpjs_employment_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('late_penalty_per_minute')->default(0);
            $table->unsignedBigInteger('recurring_deduction')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('status', ['draft', 'finalized'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['period_start', 'period_end']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('employee_name');
            $table->string('employee_number')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->unsignedSmallInteger('attendance_days')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->decimal('overtime_hours', 8, 2)->default(0);
            $table->unsignedBigInteger('base_salary')->default(0);
            $table->unsignedBigInteger('fixed_allowance')->default(0);
            $table->unsignedBigInteger('variable_allowance')->default(0);
            $table->unsignedBigInteger('overtime_hourly_rate')->default(0);
            $table->unsignedBigInteger('overtime_pay')->default(0);
            $table->decimal('pph21_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('pph21_deduction')->default(0);
            $table->decimal('bpjs_health_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('bpjs_health_deduction')->default(0);
            $table->decimal('bpjs_employment_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('bpjs_employment_deduction')->default(0);
            $table->unsignedBigInteger('late_penalty_per_minute')->default(0);
            $table->unsignedBigInteger('late_deduction')->default(0);
            $table->unsignedBigInteger('other_deduction')->default(0);
            $table->unsignedBigInteger('gross_salary')->default(0);
            $table->unsignedBigInteger('total_deduction')->default(0);
            $table->unsignedBigInteger('net_salary')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_period_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('payroll_profiles');
    }
};
