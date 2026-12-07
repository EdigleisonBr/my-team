<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Time cliente (tenant) com a assinatura (seção 7.3)
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->unique()->constrained('teams')->restrictOnDelete();
            $table->string('slug', 60)->unique();
            $table->string('responsible_name', 120)->nullable();
            $table->string('responsible_phone', 20)->nullable();
            $table->date('active_until');
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->foreign('created_by_club_id')->references('id')->on('clubs')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->after('password')->constrained('clubs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('club_id');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropForeign(['created_by_club_id']);
        });

        Schema::dropIfExists('clubs');
    }
};
