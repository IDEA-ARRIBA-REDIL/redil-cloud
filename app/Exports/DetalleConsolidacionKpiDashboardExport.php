<?php

namespace App\Exports;

use App\Helpers\Helpers;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DetalleConsolidacionKpiDashboardExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    protected $usuarios;

    protected $datos;

    protected array $camposUsuarioSeleccionados;

    protected $tareasSeleccionadas;

    protected array $bitacorasTareasPorUsuario;

    public function __construct($usuarios, $datos = [])
    {
        $this->usuarios = $usuarios;
        $this->datos = $datos;

        $disponibles = array_keys(self::camposUsuarioDisponibles());
        $solicitados = $datos['camposUsuario'] ?? [];
        $this->tareasSeleccionadas = $datos['tareasSeleccionadas'] ?? collect();
        $this->bitacorasTareasPorUsuario = $datos['bitacorasTareasPorUsuario'] ?? [];

        if (empty($solicitados) && $this->tareasSeleccionadas->isEmpty()) {
            $this->camposUsuarioSeleccionados = $disponibles;
        } else {
            $this->camposUsuarioSeleccionados = array_values(array_intersect($disponibles, $solicitados));
        }
    }

    /**
     * Catálogo de campos de usuario disponibles para la exportación dinámica.
     *
     * @return array<string, string>
     */
    public static function camposUsuarioDisponibles(): array
    {
        return [
            'nombre' => 'Nombre completo',
            'tipo_usuario' => 'Tipo de usuario',
            'tipo_documento' => 'Tipo de documento',
            'documento' => 'Número de documento',
            'edad' => 'Edad',
            'estado_civil' => 'Estado civil',
            'telefono' => 'Teléfono',
            'email' => 'Email',
            'ubicacion' => 'Ubicación (Localidad, Ciudad, País)',
            'sede' => 'Sede',
            'vinculacion' => '¿Por dónde ingresó?',
            'fecha_creacion' => 'Fecha Creación',
            'dado_baja' => '¿Dado de baja?',
            'motivo_baja' => 'Motivo de baja',
            'autor_baja' => 'Dado de baja por',
        ];
    }

    public function collection()
    {
        return $this->usuarios;
    }

    public function headings(): array
    {
        $kpiName = 'KPI';
        if (isset($this->datos['kpi'])) {
            switch ($this->datos['kpi']) {
                case 'cosecha_total':
                    $kpiName = 'Total cosecha';
                    break;
                case 'cosecha_efectiva':
                    $kpiName = 'Cosecha efectiva';
                    break;
                case 'deserciones':
                    $kpiName = 'Deserciones (Cosecha)';
                    break;
                case 'total_matriculas':
                    $kpiName = 'Total matrículas';
                    break;
                case 'matriculas_sector':
                    $kpiName = 'Matrículas de Sector';
                    break;
                case 'matriculas_templo':
                    $kpiName = 'Matrículas de Templo';
                    break;
                case 'matriculas_aptos':
                    $kpiName = 'Matrículas Aptos (Cosecha Vigentes)';
                    break;
                case 'matriculas_union_libre':
                    $kpiName = 'Matrículas Unión Libre';
                    break;
                case 'matriculas_efectivos':
                    $kpiName = 'Matrículas Efectivas';
                    break;
                case 'matriculas_deserciones':
                    $kpiName = 'Deserciones (Matrículas)';
                    break;
                case 'total_miembros':
                    $kpiName = 'Total miembros';
                    break;
                case 'miembros_ubicados':
                    $kpiName = 'Miembros ubicados en grupos';
                    break;
                case 'union_libre_matriculados':
                    $kpiName = 'Unión libre matriculados';
                    break;
                case 'miembros_formalizados':
                    $kpiName = 'Miembros que estaban en unión libre (formalizados)';
                    break;
                case 'pendientes_membresia_union_libre':
                    $kpiName = 'Pendientes por membresía (Unión libre)';
                    break;
                case 'bautismos':
                    $kpiName = 'Bautismos';
                    break;
                case 'traslados':
                    $kpiName = 'Traslados';
                    break;
                default:
                    if (str_starts_with($this->datos['kpi'], 'cosecha_vinculacion_')) {
                        $kpiName = 'Cosecha por Vinculación';
                    } elseif (str_starts_with($this->datos['kpi'], 'traslados_')) {
                        $kpiName = 'Traslados: '.(str_contains($this->datos['kpi'], 'adultos') ? 'Adultos' : 'Warriors');
                    } elseif (str_starts_with($this->datos['kpi'], 'bautismos_')) {
                        $kpiName = 'Bautismos: '.(str_contains($this->datos['kpi'], 'adultos') ? 'Adultos' : 'Warriors');
                    }
                    break;
            }
        }

        $titulo = 'Detalle de '.Helpers::termino('consolidacion').' (Dashboard): '.$kpiName;

        $filtrosInfo = '';
        if (isset($this->datos['bloqueDetalle'])) {
            $filtrosInfo .= 'Bloque: '.$this->datos['bloqueDetalle']->nombre;
        } else {
            $filtrosInfo .= 'Bloques seleccionados: '.count($this->datos['bloquesSeleccionados']);
        }

        if (isset($this->datos['sedeDetalle'])) {
            $filtrosInfo .= ' | Sede: '.$this->datos['sedeDetalle']->nombre;
        } else {
            $filtrosInfo .= ' | Sedes seleccionadas: '.count($this->datos['sedesSeleccionadas']);
        }

        $rangoInfo = isset($this->datos['rangoFechas']) ? ' | Rango: '.$this->datos['rangoFechas'] : '';
        $subtitulo = trim($filtrosInfo.$rangoInfo, ' |');

        $catalogo = self::camposUsuarioDisponibles();
        $encabezados = [];

        foreach ($this->camposUsuarioSeleccionados as $campo) {
            if (isset($catalogo[$campo])) {
                $encabezados[] = $catalogo[$campo];
            }
        }

        foreach ($this->tareasSeleccionadas as $tarea) {
            $encabezados[] = $tarea->nombre;
        }

        return [
            [$titulo],
            [$subtitulo],
            [''],
            $encabezados,
        ];
    }

    public function map($usuario): array
    {
        $telefonos = collect([$usuario->telefono_fijo, $usuario->telefono_movil, $usuario->telefono_otro])->filter();

        $reporteBaja = null;
        $estaDadoDeBaja = false;
        if (array_intersect(['dado_baja', 'motivo_baja', 'autor_baja'], $this->camposUsuarioSeleccionados)) {
            $reporteBaja = $usuario->obtenerReporteBajaPorBitacora(
                $this->datos['inicio'] ?? null,
                $this->datos['fin'] ?? null
            );
            $estaDadoDeBaja = $reporteBaja !== null || $usuario->trashed();
        }

        $fila = [];

        foreach ($this->camposUsuarioSeleccionados as $campo) {
            $fila[] = match ($campo) {
                'nombre' => $usuario->nombre(3),
                'tipo_usuario' => $usuario->tipoUsuario?->nombre ?? 'N/A',
                'tipo_documento' => $usuario->tipoIdentificacion?->nombre ?? 'N/A',
                'documento' => $usuario->identificacion ?: 'N/A',
                'edad' => $usuario->fecha_nacimiento ? ($usuario->edad() > 1 ? $usuario->edad().' años' : $usuario->edad().' año') : 'N/A',
                'estado_civil' => $usuario->estadoCivil?->nombre ?? 'N/A',
                'telefono' => $telefonos->isNotEmpty() ? $telefonos->implode(', ') : 'N/A',
                'email' => $usuario->email ?? 'N/A',
                'ubicacion' => $usuario->ubicacionTexto() ?? 'N/A',
                'sede' => $usuario->sede?->nombre ?? 'N/A',
                'vinculacion' => $usuario->tipoVinculacion?->nombre ?? 'N/A',
                'fecha_creacion' => $usuario->created_at ? $usuario->created_at->format('Y-m-d') : 'N/A',
                'dado_baja' => $estaDadoDeBaja ? 'Sí' : 'No',
                'motivo_baja' => $estaDadoDeBaja ? ($reporteBaja?->tipo?->nombre ?? $reporteBaja?->motivo ?? 'No especificado') : 'N/A',
                'autor_baja' => $estaDadoDeBaja ? ($reporteBaja?->autor ? $reporteBaja->autor->nombre(3) : 'No registrado') : 'N/A',
                default => 'N/A',
            };
        }

        foreach ($this->tareasSeleccionadas as $tarea) {
            $clave = $usuario->id.'_'.$tarea->id;
            $fila[] = $this->bitacorasTareasPorUsuario[$clave] ?? 'Sin gestión';
        }

        return $fila;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FF2E7D32']]],
            2 => ['font' => ['bold' => true, 'color' => ['argb' => 'FF444444']]],
            4 => ['font' => ['bold' => true]],
        ];
    }
}
