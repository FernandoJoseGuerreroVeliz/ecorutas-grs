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
        // 1. Tabla de Ciudadanos (independiente de administradores y trabajadores)
        if (!Schema::hasTable('ciudadanos')) {
            Schema::create('ciudadanos', function (Blueprint $table) {
                $table->id();
                $table->string('dni', 8)->unique();
                $table->string('nombres');
                $table->string('apellidos');
                $table->string('email')->unique();
                $table->string('telefono', 20)->nullable();
                $table->string('password');
                $table->text('direccion')->nullable();
                $table->foreignId('zona_id')->nullable()->constrained('zonas')->nullOnDelete();
                $table->string('estado', 20)->default('Activo');
                $table->timestamps();
            });
        }

        // 2. Columnas para tracking y seguimiento en programacion_detalles
        if (Schema::hasTable('programacion_detalles')) {
            Schema::table('programacion_detalles', function (Blueprint $table) {
                if (!Schema::hasColumn('programacion_detalles', 'hora_inicio_recorrido')) {
                    $table->timestamp('hora_inicio_recorrido')->nullable()->after('estado');
                }
                if (!Schema::hasColumn('programacion_detalles', 'hora_fin_recorrido')) {
                    $table->timestamp('hora_fin_recorrido')->nullable()->after('hora_inicio_recorrido');
                }
                if (!Schema::hasColumn('programacion_detalles', 'ultima_lat')) {
                    $table->decimal('ultima_lat', 10, 7)->nullable()->after('hora_fin_recorrido');
                }
                if (!Schema::hasColumn('programacion_detalles', 'ultima_lng')) {
                    $table->decimal('ultima_lng', 10, 7)->nullable()->after('ultima_lat');
                }
                if (!Schema::hasColumn('programacion_detalles', 'velocidad_kmh')) {
                    $table->decimal('velocidad_kmh', 5, 2)->nullable()->after('ultima_lng');
                }
                if (!Schema::hasColumn('programacion_detalles', 'rumbo')) {
                    $table->decimal('rumbo', 5, 2)->nullable()->after('velocidad_kmh');
                }
                if (!Schema::hasColumn('programacion_detalles', 'ubicacion_actualizada_en')) {
                    $table->timestamp('ubicacion_actualizada_en')->nullable()->after('rumbo');
                }
            });
        }

        // 3. Tabla de turnos individuales por trabajador en cada programacion detalle
        if (!Schema::hasTable('programacion_detalle_turnos_personal')) {
            Schema::create('programacion_detalle_turnos_personal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programacion_detalle_id')->constrained('programacion_detalles')->cascadeOnDelete();
                $table->foreignId('personal_id')->constrained('personals')->cascadeOnDelete();
                $table->string('rol_en_turno', 30); // Conductor o Ayudante
                $table->string('estado', 20)->default('Pendiente'); // Pendiente, En Curso, Finalizado
                $table->timestamp('hora_inicio')->nullable();
                $table->timestamp('hora_fin')->nullable();
                $table->timestamps();

                $table->unique(['programacion_detalle_id', 'personal_id'], 'prog_det_personal_unique');
            });
        }

        // 4. Historial de trazas GPS emitidas por los camiones
        if (!Schema::hasTable('recorrido_ubicaciones')) {
            Schema::create('recorrido_ubicaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programacion_detalle_id')->constrained('programacion_detalles')->cascadeOnDelete();
                $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->nullOnDelete();
                $table->foreignId('conductor_id')->nullable()->constrained('personals')->nullOnDelete();
                $table->decimal('lat', 10, 7);
                $table->decimal('lng', 10, 7);
                $table->decimal('velocidad_kmh', 5, 2)->default(0);
                $table->decimal('rumbo', 5, 2)->default(0);
                $table->timestamp('registrado_en')->useCurrent();
                $table->timestamps();

                $table->index(['programacion_detalle_id', 'registrado_en']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recorrido_ubicaciones');
        Schema::dropIfExists('programacion_detalle_turnos_personal');

        if (Schema::hasTable('programacion_detalles')) {
            Schema::table('programacion_detalles', function (Blueprint $table) {
                $table->dropColumn([
                    'hora_inicio_recorrido',
                    'hora_fin_recorrido',
                    'ultima_lat',
                    'ultima_lng',
                    'velocidad_kmh',
                    'rumbo',
                    'ubicacion_actualizada_en',
                ]);
            });
        }

        Schema::dropIfExists('ciudadanos');
    }
};
