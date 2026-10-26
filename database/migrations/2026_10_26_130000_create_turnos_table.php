<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->decimal('total_horas', 4, 2)->default(8.00);
            $table->boolean('cruza_medianoche')->default(false);
            $table->string('color', 20)->default('#16a34a');
            $table->text('descripcion')->nullable();
            $table->string('estado', 20)->default('Activo');
            $table->boolean('es_protegido')->default(false);
            $table->timestamps();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turnos');
    }
};
