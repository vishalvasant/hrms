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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('loan_type_id');
            $table->decimal('amount', 12, 2);
            $table->decimal('total_amount_to_pay', 12, 2);
            $table->decimal('monthly_installment', 12, 2);
            
            // Loan Details
            $table->integer('tenure_months');
            $table->decimal('interest_rate', 5, 2);
            $table->enum('interest_type', ['flat', 'reducing'])->default('flat');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['pending', 'approved', 'rejected', 'disbursed', 'completed', 'cancelled'])->default('pending');
            
            // Approval Details
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Rejection Details
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->dateTime('rejected_at')->nullable();
            
            // Disbursement Details
            $table->date('disbursement_date')->nullable();
            $table->string('disbursement_method')->nullable();
            $table->text('disbursement_notes')->nullable();
            
            // Additional Information
            $table->text('purpose')->nullable();
            $table->text('guarantor_details')->nullable();
            $table->text('documents')->nullable(); // JSON field to store document paths
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign Keys
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('loan_type_id')->references('id')->on('loan_types')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('rejected_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
