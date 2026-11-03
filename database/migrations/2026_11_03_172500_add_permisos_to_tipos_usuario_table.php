<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tipos_usuario') && ! Schema::hasColumn('tipos_usuario', 'permisos')) {
            Schema::table('tipos_usuario', function (Blueprint $table) {
                $table->json('permisos')->nullable()->after('es_defecto');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tipos_usuario') && Schema::hasColumn('tipos_usuario', 'permisos')) {
            Schema::table('tipos_usuario', function (Blueprint $table) {
                $table->dropColumn('permisos');
            });
        }
    }
};

