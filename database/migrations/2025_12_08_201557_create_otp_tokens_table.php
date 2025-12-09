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
        Schema::create('otp_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('token', 6); // Code OTP à 6 chiffres
            $table->enum('type', ['login', 'password_reset', 'email_verification']);
            $table->string('identifier')->nullable(); // Email ou téléphone
            $table->timestamp('expires_at');
            $table->boolean('used')->default(false);
            $table->integer('attempts')->default(0); // Nombre de tentatives
            $table->json('metadata')->nullable(); // Données supplémentaires (IP, User-Agent, etc.)
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['token', 'used']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otp_tokens');
    }
};
