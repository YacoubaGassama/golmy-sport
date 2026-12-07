<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tournois, inscriptions des équipes, effectifs et matchs (§14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('sport', 30)->default('football');
            $table->string('category', 20);                // App\Enums\PlayerCategory
            $table->foreignId('season_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('format', 20);                  // App\Enums\TournamentFormat
            $table->string('status', 30)->default('draft'); // App\Enums\TournamentStatus
            $table->unsignedTinyInteger('groups_count')->nullable(); // nombre de poules
            // Effectif autorisé par équipe (RG3).
            $table->unsignedTinyInteger('min_players')->default(11);
            $table->unsignedTinyInteger('max_players')->default(18);
            // Barème des points, paramétrable par tournoi (RG6).
            $table->unsignedTinyInteger('points_win')->default(3);
            $table->unsignedTinyInteger('points_draw')->default(1);
            $table->unsignedTinyInteger('points_loss')->default(0);
            $table->text('rules')->nullable();             // règlement libre
            $table->timestamps();
        });

        // Lien entre un tournoi et un terrain utilisé.
        Schema::create('pitch_tournament', function (Blueprint $table) {
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pitch_id')->constrained()->cascadeOnDelete();
            $table->primary(['tournament_id', 'pitch_id']);
        });

        // Inscription d'une équipe à un tournoi.
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('group_name', 5)->nullable(); // poule : A, B, C…
            $table->foreignId('captain_id')->nullable()->constrained('players')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tournament_id', 'team_id']);
        });

        // Effectif : joueurs d'une équipe pour un tournoi donné.
        Schema::create('roster_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            // Copie du tournoi de l'inscription, pour que la base garantisse RG2.
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            // RG2 : dans un même tournoi, un joueur n'appartient qu'à une seule équipe.
            $table->unique(['tournament_id', 'player_id']);
        });

        // Match (« game » en code, car « match » est un mot réservé de PHP).
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('home_team_id')->nullable()->constrained('teams')->restrictOnDelete();
            $table->foreignId('away_team_id')->nullable()->constrained('teams')->restrictOnDelete();
            $table->foreignId('pitch_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('phase', 20)->default('group');   // App\Enums\GamePhase
            $table->string('group_name', 5)->nullable();
            $table->unsignedTinyInteger('round')->nullable(); // journée
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->foreignId('forfeit_team_id')->nullable()->constrained('teams')->nullOnDelete(); // équipe forfait (RG8)
            $table->string('status', 20)->default('scheduled'); // App\Enums\GameStatus
            $table->timestamps();

            // RG5 (terrain) : deux matchs ne peuvent pas avoir lieu sur le même terrain au même créneau.
            // Le conflit d'équipe (même équipe, même créneau) est vérifié par l'application.
            $table->unique(['pitch_id', 'scheduled_at']);
            $table->index(['tournament_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
        Schema::dropIfExists('roster_entries');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('pitch_tournament');
        Schema::dropIfExists('tournaments');
    }
};
