<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla "zonas" con su perímetro (polígono PostGIS).
 *
 * - "perimetro" es geometry(Polygon, 4326): longitud y latitud de GPS. Es opcional,
 *   porque una zona se puede crear primero y asignarle el perímetro después.
 * - La ubicación de la zona es solo "distrito_id"; provincia y departamento salen de ahí.
 * - El nombre es único dentro de cada distrito, sin distinguir mayúsculas.
 * - No se puede borrar un distrito que tenga zonas.
 * - El código (Z-001, Z-002...) lo genera el modelo Zona al crear.
 *
 * No se guardan: el color (sale de una paleta según el id), el número de rutas
 * (se cuenta) ni el área (se calcula con ST_Area).
 */
return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        if ($isPgsql) {
            $postgis = DB::selectOne("SELECT 1 AS ok FROM pg_extension WHERE extname = 'postgis'");
            if (! $postgis) {
                DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
            }
        }

        Schema::create('zonas', function (Blueprint $table) use ($isPgsql) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->string('nombre', 120);
            $table->foreignId('distrito_id')->index()->constrained('distritos')->restrictOnDelete();
            $table->string('estado', 20)->default('Activa');
            if (! $isPgsql) {
                $table->text('perimetro')->nullable();
            }
            $table->timestamps();
        });

        if ($isPgsql) {
            DB::statement('ALTER TABLE zonas ADD COLUMN perimetro geometry(Polygon, 4326)');
            DB::statement("ALTER TABLE zonas ADD CONSTRAINT zonas_estado_check CHECK (estado IN ('Activa', 'Inactiva'))");
            DB::statement('CREATE UNIQUE INDEX zonas_distrito_nombre_unique ON zonas (distrito_id, lower(nombre))');
            DB::statement('CREATE INDEX zonas_perimetro_gist ON zonas USING GIST (perimetro)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zonas');
    }
};