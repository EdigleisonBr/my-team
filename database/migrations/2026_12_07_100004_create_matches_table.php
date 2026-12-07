<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Partidas do time cliente; o placar aqui é a fonte oficial do resultado (seção 7.6)
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained('clubs')->cascadeOnDelete();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->foreignId('opponent_team_id')->constrained('teams')->restrictOnDelete();
            $table->date('played_on');
            $table->time('kickoff_at')->nullable();
            $table->enum('venue', ['home', 'away']);
            $table->enum('status', ['scheduled', 'played', 'walkover', 'cancelled']);
            $table->unsignedTinyInteger('goals_for')->nullable();
            $table->unsignedTinyInteger('goals_against')->nullable();
            $table->timestamps();

            $table->index(['club_id', 'played_on']);
        });

        // Gols marcados pelo time cliente (seção 7.7)
        Schema::create('match_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->enum('type', ['athlete', 'own_goal', 'guest']);
            $table->foreignId('athlete_id')->nullable()->constrained('athletes')->restrictOnDelete();
            $table->unsignedTinyInteger('quantity');
            $table->timestamps();

            $table->unique(['match_id', 'type', 'athlete_id']);
        });

        // Gols sofridos, atribuídos a quem estava no gol (seção 7.8)
        Schema::create('match_conceded_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('athlete_id')->constrained('athletes')->restrictOnDelete();
            $table->unsignedTinyInteger('quantity');
            $table->timestamps();

            $table->unique(['match_id', 'athlete_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_conceded_goals');
        Schema::dropIfExists('match_goals');
        Schema::dropIfExists('matches');
    }
};
