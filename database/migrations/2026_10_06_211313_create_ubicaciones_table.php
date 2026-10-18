<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de ubicación del Perú: departamentos, provincias y distritos.
 *
 * "codigo" es el UBIGEO oficial (2, 4 y 6 dígitos). Los datos se cargan con:
 *   php artisan db:seed --class=UbigeoSeeder
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departamentos', function (Blueprint $table) {
            $table->id();
            $table->char('codigo', 2)->unique();
            $table->string('nombre', 80);
        });

        Schema::create('provincias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departamento_id')->index()->constrained('departamentos')->restrictOnDelete();
            $table->char('codigo', 4)->unique();
            $table->string('nombre', 80);
        });

        Schema::create('distritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provincia_id')->index()->constrained('provincias')->restrictOnDelete();
            $table->char('codigo', 6)->unique();
            $table->string('nombre', 80);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distritos');
        Schema::dropIfExists('provincias');
        Schema::dropIfExists('departamentos');
    }
};