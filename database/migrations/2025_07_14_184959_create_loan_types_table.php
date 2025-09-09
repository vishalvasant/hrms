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
        Schema::create('loan_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('minimum_amount', 12, 2);
            $table->decimal('maximum_amount', 12, 2);
            $table->integer('max_tenure_months');
            $table->decimal('interest_rate', 5, 2);
            $table->enum('interest_type', ['flat', 'reducing'])->default('flat');
            $table->boolean('is_active')->default(true);
            $table->text('requirements')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_types');
    }
};
