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
        Schema::create('grupos_personal', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('turno', 20);
            $table->foreignId('zona_id')->constrained('zonas')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->json('dias');
            $table->foreignId('conductor_id')->constrained('personals')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('grupo_personal_ayudante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_personal_id')->constrained('grupos_personal')->cascadeOnDelete();
            $table->foreignId('personal_id')->constrained('personals')->restrictOnDelete();
            $table->unique(['grupo_personal_id', 'personal_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupo_personal_ayudante');
        Schema::dropIfExists('grupos_personal');
    }
};
