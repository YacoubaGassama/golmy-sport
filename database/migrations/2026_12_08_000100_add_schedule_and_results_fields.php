<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 2 : calendrier automatique (CU-A6), résultats (CU-A7), phase finale et clôture (CU-A8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            // Durée d'un match, créneau compris : sert à détecter les chevauchements (RG5).
            $table->unsignedSmallInteger('match_duration')->default(60)->after('points_loss');
            // Nombre d'équipes qualifiées par poule pour la phase finale.
            $table->unsignedTinyInteger('qualifiers_per_group')->default(2)->after('match_duration');
            // Derniers réglages utilisés pour générer le calendrier (jours, horaires, date de départ).
            $table->json('schedule_settings')->nullable()->after('qualifiers_per_group');
            // Vainqueur, enregistré à la clôture (CU-A8).
            $table->foreignId('winner_team_id')->nullable()->after('status')->constrained('teams')->nullOnDelete();
        });

        Schema::table('games', function (Blueprint $table) {
            // Tirs au but, seulement en phase finale quand le score est nul.
            $table->unsignedTinyInteger('home_penalties')->nullable()->after('away_score');
            $table->unsignedTinyInteger('away_penalties')->nullable()->after('home_penalties');
            // Place du match dans le tableau final : les vainqueurs des matchs 1 et 2 se rencontrent au tour suivant, etc.
            $table->unsignedTinyInteger('bracket_position')->nullable()->after('round');
        });
    }

    public function down(): void
    {
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['home_penalties', 'away_penalties', 'bracket_position']));
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('winner_team_id');
            $table->dropColumn(['match_duration', 'qualifiers_per_group', 'schedule_settings']);
        });
    }
};
