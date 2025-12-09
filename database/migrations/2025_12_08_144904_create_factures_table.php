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
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero_facture')->unique();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Caissier qui crée la facture
            $table->enum('statut', ['payee', 'impayee', 'partiellement_payee'])->default('impayee');
            $table->decimal('montant_total', 15, 2);
            $table->decimal('montant_restant', 15, 2)->default(0);
            $table->decimal('montant_paye', 15, 2)->default(0);
            $table->date('date_facture');
            $table->date('date_echeance')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
