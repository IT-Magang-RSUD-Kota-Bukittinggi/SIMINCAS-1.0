<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id('unit_id');
            $table->string('unit_code', 20)->unique();
            $table->string('simrs_unit_code', 50)->nullable()->unique();
            $table->string('unit_name', 100);
            $table->string('unit_type', 30);
            $table->boolean('is_active')->default(true);

            $table->index(['unit_type', 'is_active'], 'units_type_active_idx');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units', 'unit_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('role_name', 30);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->string('full_name', 100);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamp('created_at')->useCurrent()->nullable();

            $table->index(['unit_id', 'role_name', 'is_active'], 'users_unit_role_active_idx');
            $table->index(['role_name', 'is_active'], 'users_role_active_idx');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('units');
    }
};