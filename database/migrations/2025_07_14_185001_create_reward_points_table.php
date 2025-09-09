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
        Schema::create('reward_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            
            // Points Information
            $table->decimal('points', 10, 2);
            $table->enum('type', ['credit', 'debit']);
            $table->string('reference_type')->nullable(); // e.g., 'award', 'redemption', 'expiry', 'manual'
            $table->unsignedBigInteger('reference_id')->nullable();
            
            // Validity Period
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            
            // Status
            $table->enum('status', ['active', 'used', 'expired', 'cancelled'])->default('active');
            
            // Redemption Information (if applicable)
            $table->dateTime('redeemed_at')->nullable();
            $table->unsignedBigInteger('redeemed_by')->nullable();
            $table->text('redemption_details')->nullable();
            
            // Additional Information
            $table->text('description');
            $table->text('notes')->nullable();
            
            // Audit Information
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign Keys
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('redeemed_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index(['employee_id', 'status', 'valid_until']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_points');
    }
};
