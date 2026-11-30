<?php

namespace App\Exports;

use Carbon\Carbon;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HomologacionesExport extends DefaultValueBinder implements FromGenerator, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    /**
     * Recibe las consultas ya filtradas para conservar el alcance y el orden de la pantalla.
     *
     * @param  array<string, Builder>  $consultas
     */
    public function __construct(private string $escuela, private array $consultas) {}

    /**
     * Recorre materias y niveles por lotes, incluyendo todas las páginas y conservando las notas cero.
     */
    public function generator(): Generator
    {
        foreach ($this->consultas as $relacion => $consulta) {
            foreach ((clone $consulta)->lazy(500) as $registro) {
                yield [
                    $this->escuela,
                    $registro->user?->nombre(4) ?? 'Usuario #'.$registro->user_id,
                    $relacion === 'materia' ? 'Materia' : 'Nivel',
                    $registro->{$relacion}?->nombre ?? '—',
                    match ((int) $registro->aprobado) {
                        1 => 'Aprobado',
                        2 => 'En proceso',
                        0 => 'Reprobado',
                        default => 'Sin estado',
                    },
                    $registro->nota_final !== null ? (float) $registro->nota_final : null,
                    $registro->fecha_homologacion ? Carbon::parse($registro->fecha_homologacion)->toDateString() : null,
                    $registro->observacion_homologacion ?: '—',
                ];
            }
        }
    }

    /**
     * Identifica las columnas visibles y añade la escuela y el tipo para distinguir ambos listados.
     */
    public function headings(): array
    {
        return ['Escuela', 'Estudiante', 'Tipo', 'Materia / Nivel', 'Estado', 'Nota final', 'Fecha de homologación', 'Observación'];
    }

    /**
     * Conserva los textos como literales, incluso cuando comienzan con un signo de fórmula.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * Reserva espacio para los nombres y las observaciones sin ensanchar excesivamente la hoja.
     */
    public function columnWidths(): array
    {
        return ['A' => 28, 'B' => 36, 'C' => 14, 'D' => 32, 'E' => 18, 'F' => 14, 'G' => 24, 'H' => 60];
    }

    /**
     * Facilita la lectura con encabezados fijos, filtros y ajuste de texto en todas las filas.
     */
    public function styles(Worksheet $sheet): array
    {
        $ultimaFila = $sheet->getHighestRow();
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:H'.$ultimaFila);
        $sheet->getStyle('A1:H'.$ultimaFila)->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getRowDimension(1)->setRowHeight(32);
        if ($ultimaFila > 1) {
            $sheet->getStyle('F2:F'.$ultimaFila)->getNumberFormat()->setFormatCode('0.00');
        }

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '24624D']],
            ],
        ];
    }
}
