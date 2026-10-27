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
        if (! Schema::hasColumn('programacion_detalle_cambios', 'origen')) {
            Schema::table('programacion_detalle_cambios', function (Blueprint $table) {
                $table->string('origen', 20)->default('individual')->after('tipo');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('programacion_detalle_cambios', 'origen')) {
            Schema::table('programacion_detalle_cambios', function (Blueprint $table) {
                $table->dropColumn('origen');
            });
        }
    }
};
