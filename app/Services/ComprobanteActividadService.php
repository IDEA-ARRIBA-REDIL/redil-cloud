<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Iglesia;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Models\ThemeSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use Brick\Math\BigDecimal;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ComprobanteActividadService
{
    public function __construct(
        private readonly EstadoFinancieroService $finanzas,
        private readonly AbonosActividadService $abonos,
        private readonly BrandingEntitlementService $marca,
    ) {}

    public function habilitado(Inscripcion $inscripcion): bool
    {
        return $inscripcion->exists && ! $inscripcion->es_invitacion_directa
            && (bool) $inscripcion->actividadParaInforme()?->enviar_comprobante_completo;
    }

    public function puedeEmitir(Inscripcion $inscripcion, ?Pago $pago = null): bool
    {
        if (! $this->habilitado($inscripcion)) {
            return false;
        }

        $compra = $inscripcion->compra;
        if ($pago) {
            return $compra && $this->finanzas->pagosAprobados($compra)->whereKey($pago->id)->exists();
        }

        return (int) $inscripcion->estado === Inscripcion::ESTADO_REALIZADA
            && $this->abonos->habilitaAsistencia($inscripcion)
            && (ImporteMonetario::comparar($compra?->valor, 0) === 0
                || ($compra && $this->finanzas->pagosAprobados($compra)->exists()));
    }

    public function nombreArchivo(Inscripcion $inscripcion, ?Pago $pago = null): string
    {
        if ($pago) {
            return 'Comprobante-Pago-'.$pago->id.'-Inscripcion-'.$inscripcion->id.'.pdf';
        }

        return 'Comprobante-Inscripcion-'.$inscripcion->id.'.pdf';
    }

    public function adjunto(Inscripcion $inscripcion, ?Pago $pago = null): Attachment
    {
        return Attachment::fromData(fn (): string => $this->generar($inscripcion, $pago)->output(), $this->nombreArchivo($inscripcion, $pago))
            ->withMime('application/pdf');
    }

    public function generar(Inscripcion $inscripcion, ?Pago $pago = null): DocumentoPdf
    {
        $inscripcion->loadMissing([
            'user.tipoIdentificacion', 'categoriaActividad.actividad', 'compra.actividad', 'compra.moneda',
            'compra.user.tipoIdentificacion', 'compra.tipoIdentificacionComprador', 'compra.carritos.categoria',
            'respuestas.elemento.tipoElemento', 'respuestas.elemento.opciones',
            'compra.respuestas.elemento.tipoElemento', 'compra.respuestas.elemento.opciones',
        ]);
        $actividad = $inscripcion->actividadParaInforme();
        $compra = $inscripcion->compra;
        $pagos = $compra ? $this->finanzas->pagosAprobados($compra)->with(['tipoPago', 'estadoPago'])->latest('id')->get() : collect();
        $pago = $pago ? $pagos->find($pago->id) : $pagos->first();
        $total = ImporteMonetario::normalizar($compra?->valor);
        $abonado = ImporteMonetario::sumar($pagos->pluck('valor'));
        $saldo = (string) BigDecimal::max(BigDecimal::of($total)->minus($abonado), '0.00');
        $iglesia = Iglesia::query()->first();
        $color = ThemeSetting::query()->where('class', 'primary')->where('is_active', true)->value('value');
        $tipoComprador = $compra?->user?->tipoIdentificacion ?? $compra?->tipoIdentificacionComprador;
        $compradorEsVisitante = $compra && ! $compra->user_id && ! $inscripcion->user_id && ! $inscripcion->inscripcion_asociada;
        $tipoInscrito = $inscripcion->user?->tipoIdentificacion ?? ($compradorEsVisitante ? $tipoComprador : null);

        return Pdf::loadView('pdf.comprobante-actividad', [
            'actividad' => $actividad, 'inscripcion' => $inscripcion, 'compra' => $compra,
            'pago' => $pago, 'total' => $total, 'abonado' => $abonado, 'saldo' => $saldo,
            'moneda' => $compra?->moneda?->nombre_corto ?? 'COP', 'iglesia' => $iglesia,
            'logo' => $this->logo($iglesia), 'color' => preg_match('/^#[\da-f]{6}$/i', (string) $color) ? $color : '#2b4983',
            'titulo' => $pago ? 'Comprobante de pago' : 'Comprobante de inscripción',
            'qr' => (int) $inscripcion->estado === Inscripcion::ESTADO_REALIZADA ? $inscripcion->datosQrAsistencia() : null,
            'documentoComprador' => trim(($tipoComprador?->nombre ?? '').' '.$compra?->identificacionComprador()),
            'documentoInscrito' => trim(($tipoInscrito?->nombre ?? '').' '.($inscripcion->identificacionParticipante()
                ?? ($compradorEsVisitante ? $compra?->identificacionComprador() : null))),
            'respuestas' => $this->respuestas($inscripcion, $actividad),
        ])->setPaper('a4');
    }

    private function respuestas(Inscripcion $inscripcion, Actividad $actividad): Collection
    {
        $respuestas = $inscripcion->respuestasParaInforme()->sortBy('elemento.orden')
            ->map(function ($respuesta): ?array {
                $valor = $respuesta->valorParaInforme();
                if (blank($valor)) {
                    return null;
                }

                $esArchivo = in_array($respuesta->elemento->tipoElemento->clase, ['archivo', 'imagen'], true);

                return [
                    'pregunta' => $respuesta->elemento->titulo,
                    'texto' => $esArchivo ? 'Abrir archivo adjunto' : $valor,
                    'url' => $esArchivo ? $valor : null,
                ];
            })->filter()->values();

        if ($inscripcion->compra && $actividad->camposAdicionales->isNotEmpty()) {
            $adicionales = app(FormularioAbonoService::class)->adicionalesParaEdicion($inscripcion);
            foreach ($actividad->camposAdicionales as $campo) {
                if (filled($adicionales[$campo->id] ?? null)) {
                    $respuestas->push(['pregunta' => $campo->nombre, 'texto' => $adicionales[$campo->id], 'url' => null]);
                }
            }
        }

        return $respuestas;
    }

    private function logo(?Iglesia $iglesia): ?string
    {
        if ($iglesia && $this->marca->canCustomize()) {
            foreach (array_filter([$iglesia->logo_negro, $iglesia->logo]) as $archivo) {
                $imagen = $this->imagenEnLinea(Storage::get('img/iglesia/'.basename($archivo)));
                if ($imagen) {
                    return $imagen;
                }
            }
        }

        return $this->imagenEnLinea(Storage::disk('global_media')->get('logo_principal_negro.png'));
    }

    private function imagenEnLinea(?string $contenido): ?string
    {
        if (! $contenido) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido);

        return in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($contenido)
            : null;
    }
}
