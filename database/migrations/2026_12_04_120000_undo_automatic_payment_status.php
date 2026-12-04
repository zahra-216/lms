<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment overdue no longer changes student statuses (only the admin does, by hand).
 * Students the automatic check made inactive are made active again, and its two fields are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('students', 'status_reason')) {
            DB::table('students')
                ->where('status', 'inactive')
                ->where('status_reason', 'payment_overdue')
                ->update(['status' => 'active']);
        }

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['status_reason', 'access_until']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('status_reason', 30)->nullable()->after('status');
            $table->date('access_until')->nullable()->after('status_reason');
        });
    }
};
