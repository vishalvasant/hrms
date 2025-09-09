<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAttendanceColumns extends Migration
{
    public function up()
    {
        Schema::table('attendance', function (Blueprint $table) {
            // Add or modify columns as needed
            if (!Schema::hasColumn('attendance', 'is_early_leave')) {
                $table->boolean('is_early_leave')->default(false)->after('is_late');
            }
            
            if (!Schema::hasColumn('attendance', 'overtime_minutes')) {
                $table->integer('overtime_minutes')->default(0)->after('overtime_hours');
            }
            
            // Update existing columns if needed
            if (Schema::hasColumn('attendance', 'is_early_leave') && !Schema::hasColumn('attendance', 'is_early_departure')) {
                $table->renameColumn('is_early_leave', 'is_early_departure');
            }
        });
    }

    public function down()
    {
        // This is a safe down migration that won't drop existing columns
        Schema::table('attendance', function (Blueprint $table) {
            if (Schema::hasColumn('attendance', 'is_early_departure')) {
                $table->dropColumn('is_early_departure');
            }
            if (Schema::hasColumn('attendance', 'overtime_minutes')) {
                $table->dropColumn('overtime_minutes');
            }
        });
    }
}
