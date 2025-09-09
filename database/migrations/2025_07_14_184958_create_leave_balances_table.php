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
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->integer('year');
            $table->integer('total_days');
            $table->integer('used_days')->default(0);
            $table->integer('pending_days')->default(0);
            $table->integer('carried_forward')->default(0);
            $table->integer('remaining_days')->virtualAs('total_days - used_days - pending_days');
            $table->text('notes')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Composite unique key
            $table->unique(['employee_id', 'leave_type_id', 'year']);
            
            // Note: Foreign key constraints will be added in a separate migration
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
