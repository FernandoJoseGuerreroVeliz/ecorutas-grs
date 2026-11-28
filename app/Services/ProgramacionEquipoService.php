<?php

namespace App\Services;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\Turno;
use Carbon\Carbon;

class ProgramacionEquipoService
{
    public const TOLERANCIA_INICIO_MINUTOS = 15;

    public function turno(ProgramacionDetalle $detalle): ?Turno
    {
        return Turno::where('nombre', $detalle->turno)->first();
    }

    /**
     * Verifica si ya se alcanzó la ventana permitida para iniciar el recorrido
     * (desde 15 minutos antes de la hora_inicio del turno).
     */
    public function mensajeFueraDeHorarioInicio(ProgramacionDetalle $detalle): ?string
    {
        if ($detalle->estado === 'En Curso') {
            return null;
        }

        if ($detalle->fecha->isFuture() && ! $detalle->fecha->isToday()) {
            return 'La programación corresponde a una fecha futura ('.$detalle->fecha->format('d/m/Y').').';
        }

        $turno = $this->turno($detalle);
        if (! $turno || empty($turno->hora_inicio)) {
            return null;
        }

        $fechaBase = $detalle->fecha->format('Y-m-d');
        $horaInicioStr = substr((string) $turno->hora_inicio, 0, 5);
        $inicioProgramado = Carbon::parse("{$fechaBase} {$horaInicioStr}:00");
        $inicioPermitido = $inicioProgramado->copy()->subMinutes(self::TOLERANCIA_INICIO_MINUTOS);

        if (now()->lt($inicioPermitido)) {
            return "El turno {$detalle->turno} ({$horaInicioStr}) solo puede iniciarse con un máximo de "
                .self::TOLERANCIA_INICIO_MINUTOS
                ." minutos de anticipación (desde las {$inicioPermitido->format('H:i')}).";
        }

        return null;
    }

    public function esFechaOperativa(ProgramacionDetalle $detalle): bool
    {
        if ($detalle->estado === 'En Curso') {
            return true;
        }

        if ($detalle->fecha->isToday()) {
            return true;
        }

        $turno = $this->turno($detalle);
        if (! $turno?->cruza_medianoche || ! $detalle->fecha->isYesterday()) {
            return false;
        }

        $fin = Carbon::parse($detalle->fecha->format('Y-m-d').' '.$turno->hora_fin)->addDay();

        return now()->lte($fin);
    }

    /** @return list<array<string, mixed>> */
    public function equipo(ProgramacionDetalle $detalle): array
    {
        $detalle->loadMissing(['conductor', 'ayudantes']);
        $personas = collect($detalle->ayudantes->all())->prepend($detalle->conductor)->filter()->unique('id');
        $turno = $this->turno($detalle);
        $inicio = $detalle->fecha->copy()->startOfDay();
        $fin = $inicio->copy()->endOfDay();
        if ($turno?->cruza_medianoche) {
            $inicio = Carbon::parse($detalle->fecha->format('Y-m-d').' '.$turno->hora_inicio)->subHour();
            $fin = Carbon::parse($detalle->fecha->format('Y-m-d').' '.$turno->hora_fin)->addDay();
        }
        if ($detalle->estado === 'En Curso' && now()->gt($fin)) {
            $fin = now()->endOfDay();
        }

        $marcaciones = Asistencia::whereIn('personal_id', $personas->pluck('id'))
            ->whereDate('fecha', '>=', $inicio->toDateString())
            ->whereDate('fecha', '<=', $fin->toDateString())
            ->orderByDesc('fecha')->orderByDesc('hora')->orderByDesc('id')
            ->get()
            ->filter(function (Asistencia $marca) use ($inicio, $fin): bool {
                $fechaHora = Carbon::parse($marca->fecha->format('Y-m-d').' '.$marca->hora);

                return $fechaHora->betweenIncluded($inicio, $fin) && $fechaHora->lte(now());
            })
            ->groupBy('personal_id');
        $turnoNombre = $this->normalizarTurno($detalle->turno);

        return $personas->map(function (Personal $persona) use ($detalle, $marcaciones, $turnoNombre): array {
            $marcas = $marcaciones->get($persona->id);
            $ultima = $marcas?->first();
            $mismoTurno = $this->normalizarTurno((string) $ultima?->turno) === $turnoNombre;
            // Presente si la última marcación registrada es una Entrada activa (sin Salida posterior)
            $presente = $ultima?->tipo === 'Entrada' && $ultima?->estado === 'Presente';
            $motivo = $presente ? null : ($ultima?->tipo === 'Salida'
                ? 'Registró Salida; debe marcar su reingreso.'
                : 'Falta registrar una Entrada vigente para iniciar el recorrido.');

            return [
                'id' => $persona->id,
                'nombre' => $persona->nombre_completo,
                'dni' => $persona->dni,
                'rol' => (int) $persona->id === (int) $detalle->conductor_id ? 'Conductor' : 'Ayudante',
                'presente' => $presente,
                'motivo' => $motivo,
                'ultima_marcacion' => $ultima?->tipo,
                'hora_marcacion' => $ultima ? Carbon::parse($ultima->hora)->format('h:i A') : null,
            ];
        })->values()->all();
    }

    private function normalizarTurno(string $nombre): string
    {
        return mb_strtolower(trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $nombre)));
    }

    /** @param list<array<string, mixed>> $equipo
     * @return list<string>
     */
    public function motivosBloqueo(ProgramacionDetalle $detalle, Personal $personal, array $equipo, bool $requiereTodaCuadrilla = false): array
    {
        $motivos = [];
        if ((int) $detalle->conductor_id !== (int) $personal->id) {
            $motivos[] = 'Solo el conductor asignado puede iniciar la programación.';
        }
        if (! $this->esFechaOperativa($detalle)) {
            $motivos[] = 'La programación solo puede iniciarse en su fecha operativa.';
        }
        if ($msgHorario = $this->mensajeFueraDeHorarioInicio($detalle)) {
            $motivos[] = $msgHorario;
        }
        if (! in_array($detalle->estado, ['Programado', 'Reprogramado'], true)) {
            $motivos[] = 'La programación está '.$detalle->estado.' y no puede iniciarse.';
        }
        $conductor = collect($equipo)->firstWhere('id', (int) $detalle->conductor_id);
        if (! ($conductor['presente'] ?? false)) {
            $motivos[] = 'El conductor debe registrar su asistencia de Entrada antes de iniciar el recorrido.';
        }
        if ($requiereTodaCuadrilla && collect($equipo)->contains('presente', false)) {
            $motivos[] = 'El equipo asignado no está completo. Todos deben tener una Entrada vigente en este turno.';
        }

        return $motivos;
    }
}
