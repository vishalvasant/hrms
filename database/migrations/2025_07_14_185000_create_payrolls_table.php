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
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('payroll_number')->unique();
            $table->string('title');
            
            // Payroll Period
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('payment_frequency', ['monthly', 'bi_weekly', 'weekly', 'daily'])->default('monthly');
            
            // Status and Processing
            $table->enum('status', ['draft', 'processing', 'processed', 'approved', 'paid', 'cancelled'])->default('draft');
            $table->date('payment_date');
            $table->date('processed_at')->nullable();
            $table->date('paid_at')->nullable();
            
            // Financial Summary
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('net_pay', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('bonus_amount', 15, 2)->default(0);
            $table->decimal('loan_deductions', 15, 2)->default(0);
            $table->decimal('other_deductions', 15, 2)->default(0);
            
            // Approval Details
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Processed By
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->text('processing_notes')->nullable();
            
            // Additional Information
            $table->text('notes')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('processed_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index(['status', 'payment_date']);
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
