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
            // Add foreign key constraints
            $table->foreign('department_id')
                  ->references('id')
                  ->on('departments')
                  ->onDelete('set null');
                  
            $table->foreign('designation_id')
                  ->references('id')
                  ->on('designations')
                  ->onDelete('set null');
                  
            $table->foreign('reporting_to')
                  ->references('id')
                  ->on('employees')
                  ->onDelete('set null');
                  
            $table->foreign('status_id')
                  ->references('id')
                  ->on('employee_statuses')
                  ->onDelete('restrict');
                  
            $table->foreign('shift_id')
                  ->references('id')
                  ->on('shifts')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['designation_id']);
            $table->dropForeign(['reporting_to']);
            $table->dropForeign(['status_id']);
            $table->dropForeign(['shift_id']);
        });
    }
};
