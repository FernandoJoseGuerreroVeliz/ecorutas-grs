<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Datos adicionales de la zona: descripción y residuos promedio (kg por día). Ambos son opcionales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zonas', function (Blueprint $table) {
            $table->text('descripcion')->nullable();
            $table->decimal('residuos_promedio_kg', 10, 2)->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE zonas ADD CONSTRAINT zonas_residuos_check CHECK (residuos_promedio_kg IS NULL OR residuos_promedio_kg >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE zonas DROP CONSTRAINT IF EXISTS zonas_residuos_check');
        }

        Schema::table('zonas', function (Blueprint $table) {
            $table->dropColumn(['descripcion', 'residuos_promedio_kg']);
        });
    }
};