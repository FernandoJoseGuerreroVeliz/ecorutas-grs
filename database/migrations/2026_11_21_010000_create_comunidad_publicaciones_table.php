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
        if (!Schema::hasTable('comunidad_publicaciones')) {
            Schema::create('comunidad_publicaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ciudadano_id')->nullable()->constrained('ciudadanos')->nullOnDelete();
                $table->foreignId('zona_id')->nullable()->constrained('zonas')->nullOnDelete();
                $table->string('autor_nombre', 120)->default('Vecino EcoRutas');
                $table->string('tipo', 50)->default('Comentario');
                $table->text('contenido');
                $table->string('foto_url', 255)->nullable();
                $table->unsignedInteger('likes_count')->default(0);
                $table->string('estado', 20)->default('activo');
                $table->timestamps();

                $table->index(['zona_id', 'created_at']);
                $table->index(['tipo', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comunidad_publicaciones');
    }
};
