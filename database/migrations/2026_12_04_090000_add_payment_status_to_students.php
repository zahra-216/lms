<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // "payment_overdue" when the overdue check made the student inactive (only then is it switched back
            // automatically); empty when the admin chose the status
            $table->string('status_reason', 30)->nullable()->after('status');
            // set by the admin: the overdue check leaves the student's status alone up to and including this date
            $table->date('access_until')->nullable()->after('status_reason');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['status_reason', 'access_until']);
        });
    }
};
