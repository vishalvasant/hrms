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
        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id');
            $table->date('due_date');
            $table->date('payment_date')->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('principal_amount', 12, 2);
            $table->decimal('interest_amount', 12, 2);
            
            // Payment Details
            $table->enum('status', ['pending', 'paid', 'overdue', 'partially_paid', 'written_off'])->default('pending');
            $table->decimal('paid_amount', 12, 2)->default(0);
            
            // Payment Reference
            $table->string('payment_reference')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('payment_notes')->nullable();
            
            // Late Payment Details
            $table->decimal('late_payment_charge', 12, 2)->default(0);
            $table->integer('days_overdue')->default(0);
            
            // Processed By
            $table->unsignedBigInteger('received_by')->nullable();
            $table->dateTime('processed_at')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Indexes
            $table->index(['loan_id', 'due_date']);
            $table->index(['status', 'due_date']);
            
            // Note: Foreign key constraints will be added in a separate migration
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
    }
};
