<?php

namespace App\Livewire\Carrito;

use App\Models\Actividad;
use App\Models\Compra;
use App\Models\Sede;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class Destinatario extends Component
{
    public Actividad $actividad;

    public $sedes;

    public $centro;

    public $contador;

    public $totalSecciones;

    public $rolActivo;

    public $usuario;

    public $sedeSeleccionadaId = null;

    public function mount(Actividad $actividad)
    {
        $this->actividad = $actividad;
        // Cargar TODAS las sedes de la iglesia desde la tabla principal 'sedes' (App\Models\Sede)
        $this->sedes = Sede::orderBy('nombre', 'asc')->get()->map(function ($sede) {
            return [
                'id' => $sede->id,
                'nombre' => $sede->nombre,
                'direccion' => $sede->direccion ?? '',
                'barrio' => $sede->direccion ?? '',
                'latitud' => $sede->latitud,
                'longitud' => $sede->longitud,
            ];
        });

        $this->centro = [
            'lat' => 4.60971, // Latitud de Bogotá
            'lng' => -74.08175, // Longitud de Bogotá
        ];

        if (Auth::check()) {
            $user = auth()->user();
            $this->rolActivo = $user?->roles()->wherePivot('activo', true)->first() ?? $user?->roles()->first();
            $this->usuario = $user;
        }

        if (count($actividad->destinatarios) > 0) {
            $this->contador = 1;
            $this->totalSecciones = 4;
        } else {
            $this->contador = 1;
            $this->totalSecciones = 3;
        }

        // Intentar recuperar selección previa si existe compra
        $compra = Compra::where('user_id', auth()->id())
            ->where('actividad_id', $actividad->id)
            ->where('estado', 1) // Pendiente
            ->latest()
            ->first();

        if ($compra && $compra->destinatario_id) {
            $this->sedeSeleccionadaId = $compra->destinatario_id;
        }
    }

    public function seleccionarSede($id)
    {
        $this->sedeSeleccionadaId = $id;
        // Opcional: Notificar al usuario o actualizar mapa
        $this->dispatch('sede-seleccionada', id: $id);
    }

    public function volverAtras()
    {
        $compra = Compra::where('user_id', auth()->id())
            ->where('actividad_id', $this->actividad->id)
            ->latest('id')
            ->first();

        if ($this->actividad->tipo && $this->actividad->tipo->tipo_escuelas) {
            return redirect()->route('carrito.escuelasCarrito', [
                'compra' => $compra?->id ?? 0,
                'actividad' => $this->actividad,
                'primeraVez' => $compra ? 0 : 1,
            ]);
        }

        if ($this->actividad->elementos->count() > 0 && $compra) {
            return redirect()->route('carrito.formulario', [
                'compra' => $compra,
                'actividad' => $this->actividad,
            ]);
        }

        return redirect()->route('carrito.carrito', ['actividad' => $this->actividad]);
    }

    public function procesarPago()
    {
        if (! $this->sedeSeleccionadaId) {
            $this->dispatch('mostrarMensaje', [
                'titulo' => 'Selección Requerida',
                'mensaje' => 'Por favor selecciona una sede en el mapa o en la lista.',
                'tipo' => 'warning',
            ]);

            return;
        }

        $usuario = auth()->user();

        // Buscar o crear la compra incluyendo los campos obligatorios del comprador
        $compra = Compra::firstOrCreate(
            [
                'user_id' => $usuario->id,
                'actividad_id' => $this->actividad->id,
                'estado' => 1, // Pendiente
            ],
            [
                'fecha' => now(),
                'valor' => 0, // Se calculará después o ya viene calculado
                'moneda_id' => $this->actividad->monedas()->first()?->id ?? 1,
                'nombre_completo_comprador' => $usuario->nombre(3),
                'identificacion_comprador' => $usuario->identificacion ?? '',
                'telefono_comprador' => $usuario->telefono_movil ?: '111111111',
                'email_comprador' => $usuario->email ?? '',
                'metodo_pago_id' => 0,
            ]
        );

        // Guardar la selección en la Compra para consistencia
        $compra->destinatario_id = $this->sedeSeleccionadaId;
        $compra->save();

        if ($this->actividad->tipo && $this->actividad->tipo->tipo_escuelas) {
            $matricula = $compra->matriculas()->where('user_id', auth()->id())->latest('id')->first();

            if ($matricula) {
                $matricula->update(['material_sede_id' => $this->sedeSeleccionadaId]);
                Log::info("Destinatario: Sede de material guardada exitosamente en Matricula ID {$matricula->id} -> material_sede_id: {$this->sedeSeleccionadaId}");
            } else {
                Log::warning('Destinatario: No se encontró matrícula para actualizar sede material. User: '.auth()->id().', Actividad: '.$this->actividad->id);
            }
        }

        // Redirigir al checkout
        return redirect()->route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]);
    }

    public function render()
    {
        return view('livewire.carrito.destinatario');
    }
}
