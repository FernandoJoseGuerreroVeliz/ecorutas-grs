<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tipos_usuario')) {
            Schema::create('tipos_usuario', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 80)->unique();
                $table->string('descripcion', 255)->nullable();
                $table->boolean('es_defecto')->default(false);
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            ['nombre' => 'ADMINISTRADOR', 'descripcion' => 'Acceso total y administración del sistema', 'es_defecto' => true],
            ['nombre' => 'SUPERVISOR', 'descripcion' => 'Supervisión de operaciones, rutas y personal', 'es_defecto' => true],
            ['nombre' => 'OPERADOR', 'descripcion' => 'Registro operativo de asistencias, turnos y programación', 'es_defecto' => true],
            ['nombre' => 'CONDUCTOR', 'descripcion' => 'Personal operativo conductor de unidad recolectora', 'es_defecto' => true],
            ['nombre' => 'AYUDANTE', 'descripcion' => 'Personal operativo de apoyo en recolección', 'es_defecto' => true],
        ];

        foreach ($defaults as $item) {
            DB::table('tipos_usuario')->updateOrInsert(
                ['nombre' => $item['nombre']],
                [
                    'descripcion' => $item['descripcion'],
                    'es_defecto' => $item['es_defecto'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'apellidos')) {
                $table->string('apellidos', 120)->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'dni')) {
                $table->string('dni', 15)->nullable()->unique()->after('apellidos');
            }
            if (! Schema::hasColumn('users', 'fecha_nacimiento')) {
                $table->date('fecha_nacimiento')->nullable()->after('dni');
            }
            if (! Schema::hasColumn('users', 'telefono')) {
                $table->string('telefono', 30)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'licencia')) {
                $table->string('licencia', 30)->nullable()->after('telefono');
            }
            if (! Schema::hasColumn('users', 'tipo_usuario_id')) {
                $table->foreignId('tipo_usuario_id')->nullable()->after('licencia')->constrained('tipos_usuario')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'tipo_usuario')) {
                $table->string('tipo_usuario', 80)->nullable()->default('ADMINISTRADOR')->after('tipo_usuario_id');
            }
            if (! Schema::hasColumn('users', 'direccion')) {
                $table->text('direccion')->nullable()->after('tipo_usuario');
            }
            if (! Schema::hasColumn('users', 'estado')) {
                $table->string('estado', 20)->default('Activo')->after('direccion');
            }
            if (! Schema::hasColumn('users', 'permisos')) {
                $table->json('permisos')->nullable()->after('profile_photo_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'tipo_usuario_id')) {
                $table->dropConstrainedForeignId('tipo_usuario_id');
            }
            $cols = array_filter(
                ['apellidos', 'dni', 'fecha_nacimiento', 'telefono', 'licencia', 'tipo_usuario', 'direccion', 'estado', 'permisos'],
                fn (string $col) => Schema::hasColumn('users', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('tipos_usuario');
    }
};

