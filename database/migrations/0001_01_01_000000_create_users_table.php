<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nickname', 30);
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->string('avatar')->nullable();
            $table->unsignedInteger('points')->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->unsignedInteger('growth_value')->default(0);
            $table->string('member_level', 16)->default('silver');
            $table->boolean('is_demo')->default(false);
            $table->rememberToken();
            $table->timestamps();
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
    }
};
