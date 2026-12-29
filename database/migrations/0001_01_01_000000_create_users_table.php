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
            $table->string('twitch_id')->unique();
            $table->string('display_name');
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('channel_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('broadcaster_id');
            $table->string('broadcaster_name');
            $table->string('token')->unique();
            $table->timestamps();
            $table->unique(['user_id', 'broadcaster_id']);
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
        Schema::dropIfExists('channel_connections');
        Schema::dropIfExists('users');
    }
};
