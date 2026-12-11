<?php

namespace App\Exports;

use App\Models\ReporteReunionServidor;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ServidoresReporteReunionExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected int $reporteReunionId
    ) {}

    public function query()
    {
        return ReporteReunionServidor::query()
            ->with(['user', 'oficio.bloque', 'asignadoPor'])
            ->where('reporte_reunion_id', $this->reporteReunionId)
            ->orderBy('reporte_reunion_oficio_id')
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'Momento',
            'Bloque / Sección',
            'Horario Bloque',
            'Duración Bloque (min)',
            'Indicaciones Bloque',
            'Oficio / Servicio',
            'Horario Efectivo Servidor',
            'Servidor',
            'Indicaciones Servidor',
            'Identificación',
            'Email',
            'Estado',
            'Motivo de rechazo',
            'Notificado',
            'Fecha respuesta',
            'Asignado por',
        ];
    }

    /**
     * @param  ReporteReunionServidor  $servidor
     */
    public function map($servidor): array
    {
        $bloque = $servidor->oficio?->bloque;

        return [
            $bloque?->etiquetaTipoHorario() ?? '',
            $bloque?->nombre ?? '',
            $bloque?->rangoHorarioFormateado() ?? '',
            $bloque?->duracion_minutos ?? '',
            $bloque?->indicaciones ?? '',
            $servidor->oficio?->nombre ?? '',
            $servidor->rangoHorarioEfectivo() ?? '',
            $servidor->user?->nombre(3) ?? 'Usuario eliminado',
            $servidor->indicaciones ?? '',
            $servidor->user?->identificacion ?? '',
            $servidor->user?->email ?? '',
            $servidor->etiquetaEstado(),
            $servidor->motivo_rechazo ?? '',
            $servidor->notificado_at ? $servidor->notificado_at->format('Y-m-d H:i') : 'No',
            $servidor->respondido_at ? $servidor->respondido_at->format('Y-m-d H:i') : '',
            $servidor->asignadoPor?->nombre(3) ?? '',
        ];
    }
}
