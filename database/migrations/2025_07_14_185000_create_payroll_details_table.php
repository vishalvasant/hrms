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
        Schema::create('payroll_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payroll_id');
            $table->unsignedBigInteger('employee_id');
            
            // Basic Salary Information
            $table->decimal('basic_salary', 15, 2)->default(0);
            
            // Earnings
            $table->decimal('regular_earnings', 15, 2)->default(0);
            $table->decimal('overtime_earnings', 15, 2)->default(0);
            $table->decimal('allowances', 15, 2)->default(0);
            $table->decimal('bonus', 15, 2)->default(0);
            $table->decimal('incentives', 15, 2)->default(0);
            $table->decimal('reimbursements', 15, 2)->default(0);
            $table->decimal('other_earnings', 15, 2)->default(0);
            $table->decimal('total_earnings', 15, 2)->default(0);
            
            // Deductions
            $table->decimal('tax_deductions', 15, 2)->default(0);
            $table->decimal('pf_contribution', 15, 2)->default(0);
            $table->decimal('esi_contribution', 15, 2)->default(0);
            $table->decimal('professional_tax', 15, 2)->default(0);
            $table->decimal('loan_deductions', 15, 2)->default(0);
            $table->decimal('leave_deductions', 15, 2)->default(0);
            $table->decimal('other_deductions', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            
            // Net Pay
            $table->decimal('net_pay', 15, 2)->default(0);
            
            // Payment Information
            $table->enum('payment_status', ['unpaid', 'processing', 'paid', 'cancelled'])->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->date('payment_date')->nullable();
            
            // Attendance and Leave Details
            $table->integer('working_days')->default(0);
            $table->integer('present_days')->default(0);
            $table->integer('absent_days')->default(0);
            $table->integer('paid_leaves')->default(0);
            $table->integer('unpaid_leaves')->default(0);
            $table->decimal('overtime_hours', 8, 2)->default(0);
            
            // Additional Information
            $table->text('notes')->nullable();
            $table->json('earnings_breakdown')->nullable();
            $table->json('deductions_breakdown')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Note: Foreign key constraints will be added in a separate migration
            
            // Composite unique key
            $table->unique(['payroll_id', 'employee_id']);
            
            // Indexes
            $table->index(['employee_id', 'payment_status']);
            $table->index(['payment_status', 'payment_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_details');
    }
};
