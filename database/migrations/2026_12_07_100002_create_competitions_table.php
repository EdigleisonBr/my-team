<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Campeonatos do time cliente (seção 7.4)
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained('clubs')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 90);
            $table->enum('status', ['ongoing', 'finished'])->default('ongoing');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['club_id', 'name']);
            $table->unique(['club_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
