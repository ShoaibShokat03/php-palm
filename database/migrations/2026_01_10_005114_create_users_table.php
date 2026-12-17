<?php

use App\Database\Migration;
use App\Database\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Matches App\Modules\Users\Model. App::isAdmin() checks role = 'admin'.
        Schema::create('users', function ($table) {
            // Auto includes: id, active, deleted, created_by, updated_by, created_at, updated_at
            $table->string('role', 20)->default('user');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('gender', 20)->default('');
            $table->text('address')->nullable();
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::drop('users');
    }
};
