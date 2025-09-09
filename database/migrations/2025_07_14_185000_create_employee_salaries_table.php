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
        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('salary_component_id');
            
            // Salary Component Details
            $table->decimal('amount', 12, 2);
            $table->enum('value_type', ['fixed', 'percentage', 'formula']);
            $table->string('based_on')->nullable();
            $table->text('formula')->nullable();
            
            // Effective Date Range
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            
            // Approval
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('draft');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Additional Information
            $table->text('notes')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Note: Foreign key constraints will be added in a separate migration
            
            // Composite unique key
            $table->unique(['employee_id', 'salary_component_id', 'effective_from'], 'emp_salary_component_effective_date');
            
            // Indexes - Using a shorter name to avoid MySQL identifier length limit
            $table->index(
                ['employee_id', 'is_active', 'effective_from', 'effective_to'],
                'emp_salaries_active_date_range'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_salaries');
    }
};
