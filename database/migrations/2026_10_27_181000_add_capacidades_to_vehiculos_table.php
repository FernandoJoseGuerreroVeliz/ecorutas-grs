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
        Schema::table('vehiculos', function (Blueprint $table) {
            if (! Schema::hasColumn('vehiculos', 'capacidad_carga_tn')) {
                $table->decimal('capacidad_carga_tn', 8, 2)->nullable()->after('capacidad');
            }
            if (! Schema::hasColumn('vehiculos', 'capacidad_combustible')) {
                $table->decimal('capacidad_combustible', 8, 2)->nullable()->default(60.00)->after('capacidad_carga_tn');
            }
            if (! Schema::hasColumn('vehiculos', 'capacidad_compactacion')) {
                $table->decimal('capacidad_compactacion', 8, 2)->nullable()->default(8.00)->after('capacidad_combustible');
            }
            if (! Schema::hasColumn('vehiculos', 'capacidad_personas')) {
                $table->unsignedSmallInteger('capacidad_personas')->default(3)->after('capacidad_compactacion');
            }
            if (! Schema::hasColumn('vehiculos', 'descripcion')) {
                $table->text('descripcion')->nullable()->after('capacidad_personas');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehiculos', function (Blueprint $table) {
            $colsToDrop = [];
            foreach (['capacidad_carga_tn', 'capacidad_combustible', 'capacidad_compactacion', 'capacidad_personas', 'descripcion'] as $col) {
                if (Schema::hasColumn('vehiculos', $col)) {
                    $colsToDrop[] = $col;
                }
            }
            if (! empty($colsToDrop)) {
                $table->dropColumn($colsToDrop);
            }
        });
    }
};
