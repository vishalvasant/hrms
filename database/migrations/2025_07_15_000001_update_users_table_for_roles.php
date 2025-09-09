<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Add new columns
            $table->string('username')->unique()->nullable()->after('email');
            $table->string('phone', 20)->nullable()->after('username');
            $table->string('user_type', 20)->default('employee')->after('phone');
            $table->string('status', 20)->default('active')->after('user_type');
            $table->string('timezone')->nullable()->after('status');
            $table->string('locale', 10)->default('en')->after('timezone');
            $table->string('theme', 20)->default('light')->after('locale');
            $table->text('two_factor_secret')->nullable()->after('theme');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->string('profile_photo_path', 2048)->nullable()->after('two_factor_confirmed_at');
            $table->json('settings')->nullable()->after('profile_photo_path');
            
            // Modify existing columns
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            
            // Add indexes
            $table->index('user_type');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop added columns
            $table->dropColumn([
                'username',
                'phone',
                'user_type',
                'status',
                'timezone',
                'locale',
                'theme',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'profile_photo_path',
                'settings'
            ]);
            
            // Revert column modifications
            $table->string('name')->change();
            $table->string('email')->change();
        });
    }
};
