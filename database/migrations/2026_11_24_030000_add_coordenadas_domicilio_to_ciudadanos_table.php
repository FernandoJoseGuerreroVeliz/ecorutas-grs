<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ciudadanos')) {
            Schema::table('ciudadanos', function (Blueprint $table) {
                if (!Schema::hasColumn('ciudadanos', 'latitud')) {
                    $table->decimal('latitud', 10, 7)->nullable()->after('direccion');
                }
                if (!Schema::hasColumn('ciudadanos', 'longitud')) {
                    $table->decimal('longitud', 10, 7)->nullable()->after('latitud');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ciudadanos')) {
            Schema::table('ciudadanos', function (Blueprint $table) {
                if (Schema::hasColumn('ciudadanos', 'longitud')) {
                    $table->dropColumn('longitud');
                }
                if (Schema::hasColumn('ciudadanos', 'latitud')) {
                    $table->dropColumn('latitud');
                }
            });
        }
    }
};
