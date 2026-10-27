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
        Schema::create('marcas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('pais', 60)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        Schema::create('colores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('hex', 20)->default('#16a34a');
            $table->timestamps();
        });

        Schema::create('tipos_vehiculo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('modelos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->foreignId('marca_id')->nullable()->constrained('marcas')->nullOnDelete();
            $table->string('marca')->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->nullable()->unique();
            $table->string('placa')->unique();
            $table->foreignId('marca_id')->nullable()->constrained('marcas')->nullOnDelete();
            $table->foreignId('modelo_id')->nullable()->constrained('modelos')->nullOnDelete();
            $table->string('modelo')->nullable();
            $table->foreignId('color_id')->nullable()->constrained('colores')->nullOnDelete();
            $table->string('color')->nullable();
            $table->foreignId('tipo_id')->nullable()->constrained('tipos_vehiculo')->nullOnDelete();
            $table->string('tipo')->nullable()->default('Compactador de Residuos');
            $table->unsignedSmallInteger('anio')->nullable()->default(2024);
            $table->string('capacidad');
            $table->decimal('capacidad_carga_tn', 8, 2)->nullable();
            $table->decimal('capacidad_combustible', 8, 2)->nullable()->default(60.00);
            $table->decimal('capacidad_compactacion', 8, 2)->nullable()->default(8.00);
            $table->unsignedSmallInteger('capacidad_personas')->default(3);
            $table->text('descripcion')->nullable();
            $table->string('estado')->default('Disponible');
            $table->timestamps();
        });

        Schema::create('vehiculo_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->cascadeOnDelete();
            $table->string('ruta');
            $table->boolean('es_principal')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehiculo_imagenes');
        Schema::dropIfExists('vehiculos');
        Schema::dropIfExists('modelos');
        Schema::dropIfExists('tipos_vehiculo');
        Schema::dropIfExists('colores');
        Schema::dropIfExists('marcas');
    }
};
