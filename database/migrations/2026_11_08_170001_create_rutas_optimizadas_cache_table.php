<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabla para almacenar en caché de 20 días el trazado optimizado devuelto por Google Routes API.
     * Cumple con la cláusula de retención temporal (< 30 días) de los términos de Google Maps Platform.
     */
    public function up(): void
    {
        if (!Schema::hasTable('rutas_optimizadas_cache')) {
            Schema::create('rutas_optimizadas_cache', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ruta_id')->unique()->constrained('rutas')->cascadeOnDelete();
                $table->text('trazado_polyline')->comment('Cadena codificada polyline de Google Routes API');
                $table->unsignedInteger('distancia_total_m')->nullable()->comment('Distancia total en metros');
                $table->unsignedInteger('duracion_estimada_s')->nullable()->comment('Duración estimada de recorrido en segundos');
                $table->string('hash_coordenadas', 64)->comment('MD5 de las coordenadas de la ruta para detectar modificaciones');
                $table->json('puntos_ordenados')->nullable()->comment('Array de waypoints lat/lng ordenados');
                $table->timestamp('actualizado_en')->useCurrent();
                $table->timestamp('expira_en')->index()->comment('Fecha de expiración (20 días después de la consulta)');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rutas_optimizadas_cache');
    }
};
