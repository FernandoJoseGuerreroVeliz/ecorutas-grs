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
        if (!Schema::hasTable('incidencias_ruta')) {
            Schema::create('incidencias_ruta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programacion_detalle_id')->nullable()->constrained('programacion_detalles')->nullOnDelete();
                $table->foreignId('ruta_id')->nullable()->constrained('rutas')->nullOnDelete();
                $table->foreignId('personal_id')->nullable()->constrained('personals')->nullOnDelete();
                $table->string('autor_nombre', 120)->nullable();
                $table->string('tipo', 60);
                $table->text('descripcion');
                $table->decimal('lat', 10, 7)->nullable();
                $table->decimal('lng', 10, 7)->nullable();
                $table->string('foto_url', 255)->nullable();
                $table->string('estado', 25)->default('en_revision');
                $table->boolean('es_critica')->default(false);
                $table->boolean('resuelta')->default(false);
                $table->timestamps();

                $table->index(['programacion_detalle_id', 'created_at']);
                $table->index(['personal_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidencias_ruta');
    }
};
