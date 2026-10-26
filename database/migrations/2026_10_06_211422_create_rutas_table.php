<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rutas de recojo y sus puntos.
 *
 * - Una ruta pertenece a una zona. No se puede borrar una zona que tenga rutas.
 * - El nombre es único dentro de cada zona, sin distinguir mayúsculas.
 * - El código (R-001, R-002...) lo genera el modelo Ruta al crear.
 * - "distancia_m" y "duracion_s" son datos informativos que calcula el navegador con Google.
 * - NO se guarda el trazado que devuelve Google (sus términos solo permiten conservar esas
 *   coordenadas hasta 30 días). Se guardan los puntos que eligió el administrador y el trazado
 *   se vuelve a pedir cada vez que se visualiza la ruta.
 *
 * ruta_puntos: lista ordenada de puntos de una ruta.
 *   tipo = inicio | paso | fin  (siempre hay un inicio y un fin; los pasos son opcionales)
 *   ubicacion = geometry(Point, 4326): longitud y latitud
 *   direccion y place_id son opcionales (texto y referencia que devuelve la búsqueda de Google)
 */
return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        Schema::create('rutas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->foreignId('zona_id')->index()->constrained('zonas')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->string('estado', 20)->default('Activa');
            $table->unsignedInteger('distancia_m')->nullable();
            $table->unsignedInteger('duracion_s')->nullable();
            $table->timestamps();
        });

        if ($isPgsql) {
            DB::statement("ALTER TABLE rutas ADD CONSTRAINT rutas_estado_check CHECK (estado IN ('Activa', 'Inactiva'))");
            DB::statement('CREATE UNIQUE INDEX rutas_zona_nombre_unique ON rutas (zona_id, lower(nombre))');
        }

        Schema::create('ruta_puntos', function (Blueprint $table) use ($isPgsql) {
            $table->id();
            $table->foreignId('ruta_id')->index()->constrained('rutas')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->string('tipo', 10);
            $table->string('direccion', 255)->nullable();
            $table->string('place_id', 255)->nullable();
            if (! $isPgsql) {
                $table->text('ubicacion')->nullable();
            }

            $table->unique(['ruta_id', 'orden']);
        });

        if ($isPgsql) {
            DB::statement('ALTER TABLE ruta_puntos ADD COLUMN ubicacion geometry(Point, 4326) NOT NULL');
            DB::statement("ALTER TABLE ruta_puntos ADD CONSTRAINT ruta_puntos_tipo_check CHECK (tipo IN ('inicio', 'paso', 'fin'))");
            DB::statement('CREATE INDEX ruta_puntos_ubicacion_gist ON ruta_puntos USING GIST (ubicacion)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ruta_puntos');
        Schema::dropIfExists('rutas');
    }
};