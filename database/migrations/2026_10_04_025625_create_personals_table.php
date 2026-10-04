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
        Schema::create('personals', function (Blueprint $table) {
            $table->id();
            $table->string('dni', 8)->unique();
            $table->foreignId('tipo_personal_id')->constrained('tipos_personal')->onDelete('restrict');
            $table->string('nombres');
            $table->string('apellidos');
            $table->date('fecha_nacimiento');
            $table->string('telefono', 20)->nullable();
            $table->string('email')->unique();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->string('password');
            $table->text('direccion');
            $table->string('licencia', 20)->nullable();
            $table->string('foto')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personals');
    }
};
