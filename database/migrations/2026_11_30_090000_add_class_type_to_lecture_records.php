<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecture_records', function (Blueprint $table) {
            // "online" or "physical"; empty for records made before this column existed ("Not marked")
            $table->string('class_type', 10)->nullable()->after('lecturer_id');
        });
    }

    public function down(): void
    {
        Schema::table('lecture_records', function (Blueprint $table) {
            $table->dropColumn('class_type');
        });
    }
};
