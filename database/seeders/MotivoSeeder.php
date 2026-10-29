<?php

namespace Database\Seeders;

use App\Models\Motivo;
use Illuminate\Database\Seeder;

class MotivoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $motivos = [
            ['nombre' => 'IMPREVISTOS', 'descripcion' => 'Acontecimientos inesperados en ruta o vía pública.'],
            ['nombre' => 'REPROGRAMACIÓN', 'descripcion' => 'Ajuste operativo programado con anticipación.'],
            ['nombre' => 'OTRO MOTIVOS', 'descripcion' => 'Causas varias no catalogadas.'],
            ['nombre' => 'FALLA MECÁNICA', 'descripcion' => 'Avería o problema mecánico en la unidad vehicular.'],
            ['nombre' => 'MANTENIMIENTO PREVENTIVO', 'descripcion' => 'Revisión técnica o mantenimiento programado.'],
            ['nombre' => 'FALTA DE COMBUSTIBLE', 'descripcion' => 'Desabastecimiento temporal de combustible.'],
            ['nombre' => 'DESCANSO MÉDICO', 'descripcion' => 'Incapacidad médica certificada del colaborador.'],
            ['nombre' => 'PERMISO PERSONAL', 'descripcion' => 'Permiso laboral otorgado al trabajador.'],
            ['nombre' => 'FALTA INJUSTIFICADA', 'descripcion' => 'Inasistencia del personal sin aviso previo.'],
            ['nombre' => 'CAPACITACIÓN', 'descripcion' => 'Asistencia a jornadas de capacitación o inducción.'],
            ['nombre' => 'OBRAS EN LA VÍA', 'descripcion' => 'Cierre de calles o vías por trabajos de construcción.'],
            ['nombre' => 'RESTRICCIÓN DE HORARIO', 'descripcion' => 'Limitación de acceso vial por horario municipal.'],
            ['nombre' => 'REASIGNACIÓN OPERATIVA', 'descripcion' => 'Reubicación por necesidad del servicio o cobertura urgente.'],
        ];

        foreach ($motivos as $item) {
            Motivo::firstOrCreate(
                ['nombre' => $item['nombre']],
                ['descripcion' => $item['descripcion'], 'activo' => true]
            );
        }
    }
}
