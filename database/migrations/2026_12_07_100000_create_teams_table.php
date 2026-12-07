<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo compartilhado de times: clientes e adversários (seção 7.2)
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('normalized_name', 80)->index();
            $table->string('reference', 80)->nullable();
            $table->string('normalized_reference', 80)->default('');
            $table->string('shield_path')->nullable(); // relativo a public/uploads/shields
            $table->char('primary_color', 7)->nullable();
            $table->char('secondary_color', 7)->nullable();
            $table->char('tertiary_color', 7)->nullable();
            // A FK para clubs entra depois que a tabela clubs existir
            $table->unsignedBigInteger('created_by_club_id')->nullable();
            $table->timestamps();

            // RN-T03: nome normalizado + referência normalizada são únicos
            $table->unique(['normalized_name', 'normalized_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
