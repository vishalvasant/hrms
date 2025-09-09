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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('category_id');
            
            // Expense Details
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->date('submission_date');
            
            // Payment Information
            $table->enum('payment_status', ['unpaid', 'processing', 'paid', 'rejected', 'cancelled'])->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->date('payment_date')->nullable();
            
            // Approval Workflow
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'processed'])->default('draft');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            
            // Receipt Information
            $table->boolean('has_receipt')->default(false);
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->string('receipt_mime_type')->nullable();
            
            // Project/Client Information (if applicable)
            $table->string('project_name')->nullable();
            $table->string('client_name')->nullable();
            
            // Reimbursement Details
            $table->boolean('is_billable_to_client')->default(false);
            $table->string('billable_status')->default('not_billable'); // not_billable, billable, billed
            $table->unsignedBigInteger('invoice_id')->nullable();
            
            // Additional Information
            $table->text('notes')->nullable();
            $table->json('custom_fields')->nullable();
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign Keys
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('expense_categories')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index(['employee_id', 'status']);
            $table->index(['expense_date', 'status']);
            $table->index(['category_id', 'expense_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
