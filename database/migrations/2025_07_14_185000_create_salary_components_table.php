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
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', ['earning', 'deduction', 'tax', 'reimbursement']);
            $table->enum('value_type', ['fixed', 'percentage', 'formula']);
            $table->decimal('default_value', 12, 2)->default(0);
            
            // For percentage type, the base component
            $table->string('based_on')->nullable();
            
            // For formula type
            $table->text('formula')->nullable();
            
            // Tax related
            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_epf')->default(false);
            $table->boolean('is_esi')->default(false);
            $table->boolean('is_bonus')->default(false);
            
            // Display and Ordering
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            
            // Additional Information
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_components');
    }
};
