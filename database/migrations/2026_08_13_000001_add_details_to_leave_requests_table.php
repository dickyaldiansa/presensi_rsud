<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('leave_category', 40)->nullable()->after('type');
            $table->string('contact_phone', 25)->nullable()->after('reason');
            $table->text('address_during_leave')->nullable()->after('contact_phone');
            $table->text('handover_notes')->nullable()->after('address_during_leave');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['leave_category', 'contact_phone', 'address_during_leave', 'handover_notes']);
        });
    }
};
