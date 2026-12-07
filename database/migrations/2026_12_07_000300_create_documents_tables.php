<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Licences, commission et badges, feuilles de match, diplômes, équipe nationale (§14, ajouts v2).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Licence : une par joueur et par saison (RG11, RG12).
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();        // ex. GOL-2026-0042, ne change jamais
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->foreignId('season_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 20);
            $table->string('photo_path')->nullable();
            $table->date('issued_on');
            $table->string('status', 20)->default('valid'); // App\Enums\LicenseStatus
            $table->string('status_reason')->nullable();    // motif de suspension ou d'annulation
            $table->timestamps();

            $table->unique(['player_id', 'season_id']);
        });

        Schema::create('committee_members', function (Blueprint $table) {
            $table->id();
            $table->string('last_name', 80);
            $table->string('first_name', 80);
            $table->string('role', 60);                    // fonction : président, secrétaire, délégué…
            $table->string('phone', 30)->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete(); // compte administrateur lié
            $table->timestamps();
        });

        // Badge nominatif, valable une période, révocable (RG18).
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('committee_member_id')->constrained()->cascadeOnDelete();
            $table->string('role', 60);
            $table->date('valid_from');
            $table->date('valid_until');
            $table->string('status', 20)->default('active'); // App\Enums\BadgeStatus
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        // Feuille de match : une par match (RG15).
        Schema::create('match_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('referee_name', 120)->nullable();
            $table->foreignId('man_of_the_match_id')->nullable()->constrained('players')->nullOnDelete(); // RG16
            $table->string('status', 20)->default('draft'); // App\Enums\MatchSheetStatus
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        // Composition : joueurs inscrits sur la feuille.
        Schema::create('lineups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('shirt_number');
            $table->boolean('is_starter')->default(true);
            $table->boolean('is_captain')->default(false);
            $table->timestamps();

            $table->unique(['match_sheet_id', 'player_id']);
            // RG14 : numéro de maillot unique dans une équipe.
            $table->unique(['match_sheet_id', 'team_id', 'shirt_number']);
        });

        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);                    // App\Enums\MatchEventType
            $table->unsignedTinyInteger('minute')->nullable();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->foreignId('replaced_player_id')->nullable()->constrained('players')->restrictOnDelete(); // remplacement
            $table->timestamps();
        });

        Schema::create('diplomas', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('type', 30);                    // App\Enums\DiplomaType
            $table->foreignId('tournament_id')->constrained()->restrictOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->restrictOnDelete(); // homme du match
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->date('awarded_on');
            $table->timestamps();
        });

        // Équipe nationale de Golmy (V2, tables prêtes dès maintenant).
        Schema::create('selections', function (Blueprint $table) {
            $table->id();
            $table->string('competition', 150);            // compétition visée
            $table->date('selection_date');
            $table->string('coach', 120)->nullable();
            $table->text('staff')->nullable();             // encadrement
            $table->string('status', 20)->default('draft'); // App\Enums\SelectionStatus
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('selected_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('selection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->string('position', 30)->nullable();    // poste
            $table->unsignedTinyInteger('shirt_number')->nullable();
            $table->boolean('is_captain')->default(false);
            $table->timestamps();

            $table->unique(['selection_id', 'player_id']);
        });
    }

    public function down(): void
    {
        foreach (['selected_players', 'selections', 'diplomas', 'match_events', 'lineups',
            'match_sheets', 'badges', 'committee_members', 'licenses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
