<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->unique()->after('status');
            $table->foreignId('supervisor_id')
                ->nullable()
                ->after('employee_code')
                ->constrained('employees')
                ->nullOnDelete();
            $table->date('birth_date')->nullable()->after('supervisor_id');
            $table->string('engagement_type')->default('direct-hire')->after('employment_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropUnique(['employee_code']);
            $table->dropColumn(['employee_code', 'birth_date', 'engagement_type']);
        });
    }
};
