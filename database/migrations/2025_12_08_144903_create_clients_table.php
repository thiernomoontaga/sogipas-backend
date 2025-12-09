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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('telephone');
            $table->string('email')->unique();
            $table->text('adresse');
            $table->enum('statut', ['actif', 'attention', 'bloque'])->default('actif');
            $table->decimal('limite_dette', 15, 2)->default(0);
            $table->decimal('dette_actuelle', 15, 2)->default(0);
            $table->integer('nb_transactions')->default(0);
            $table->decimal('total_achats', 15, 2)->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
