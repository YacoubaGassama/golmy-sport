<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Données de base (§14) : administrateurs, joueurs, équipes, terrains, saisons.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Administrateur = membre de la commission qui se connecte (§5).
        // Il se connecte par e-mail ; le téléphone sert à le joindre.
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
        });

        // Fiche joueur unique, réutilisée d'un tournoi à l'autre (RG1).
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('last_name', 80);
            $table->string('first_name', 80);
            $table->date('birth_date')->nullable();
            $table->string('category', 20);               // App\Enums\PlayerCategory
            $table->string('phone', 30)->nullable();      // jamais affiché au public (RG10)
            $table->string('neighborhood', 80)->nullable(); // quartier
            $table->string('photo_path')->nullable();
            // Consentement du joueur (ou des parents s'il est mineur) à l'affichage public de la photo (§13, RG13).
            $table->boolean('photo_consent')->default(false);
            $table->timestamp('archived_at')->nullable(); // archivé = n'apparaît plus dans les listes de saisie
            $table->timestamps();

            // Sert à la détection des doublons (RG1).
            $table->index(['last_name', 'first_name', 'birth_date']);
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('neighborhood', 80)->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('pitches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('location', 150)->nullable();
            $table->timestamps();
        });

        // Saison sportive : une licence est valable une saison (RG12).
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('label', 20)->unique(); // ex. « 2026-2027 »
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('pitches');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('players');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));
    }
};
