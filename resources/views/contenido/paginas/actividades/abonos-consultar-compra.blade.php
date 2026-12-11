@php
    $resultadoConsulta = session('abono_consulta_compra');
    $compraEncontrada = data_get($resultadoConsulta, 'actividad_id') === $actividad->id ? $resultadoConsulta['id'] : null;
    $numeroCompra = old('compra_id');
    $correoCompra = old('email');
@endphp

<details id="consulta-compras-abonos" @if ($desdeCarrito) name="acciones-abonos" @endif
    @if ($compraEncontrada || $errors->getBag('consultaCompraAbonos')->any()) open @endif>
    <summary class="fw-semibold text-primary">Consultar una compra existente</summary>

    @if ($compraEncontrada)
        <div class="alert alert-success d-flex flex-wrap gap-2 align-items-center justify-content-between mt-3 mb-0">
            <span role="status">Encontramos la compra #{{ $compraEncontrada }}.</span>
            <a href="{{ route('carrito.abonoCarrito', ['compra' => $compraEncontrada, 'actividad' => $actividad, 'primeraVez' => 0]) }}"
                class="btn btn-sm btn-primary">Abrir compra</a>
        </div>
    @endif

    <form action="{{ route('abonos.consultarCompra', $actividad) }}" method="POST" class="mt-3">
        @csrf
        @if ($desdeCarrito)
            <input type="hidden" name="desde_carrito" value="1">
        @endif
        <div class="row g-3 mb-3">
            <div class="col-12 @if ($desdeCarrito) col-lg-6 @endif">
                <label for="abonos-numero-compra" class="form-label">Número de compra</label>
                <input id="abonos-numero-compra" name="compra_id" type="number" min="1" step="1" required
                    class="form-control @error('compra_id', 'consultaCompraAbonos') is-invalid @enderror"
                    @error('compra_id', 'consultaCompraAbonos') aria-invalid="true" aria-describedby="abonos-error-compra" @enderror
                    value="{{ is_scalar($numeroCompra) ? $numeroCompra : '' }}">
                @error('compra_id', 'consultaCompraAbonos')
                    <div class="invalid-feedback" id="abonos-error-compra">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 @if ($desdeCarrito) col-lg-6 @endif">
                <label for="abonos-correo-recuperacion" class="form-label">Correo registrado en la compra</label>
                <input id="abonos-correo-recuperacion" name="email" type="email" autocomplete="email" maxlength="100" required
                    class="form-control @error('email', 'consultaCompraAbonos') is-invalid @enderror"
                    @error('email', 'consultaCompraAbonos') aria-invalid="true" aria-describedby="abonos-error-correo" @enderror
                    value="{{ is_scalar($correoCompra) ? $correoCompra : '' }}">
                @error('email', 'consultaCompraAbonos')
                    <div class="invalid-feedback" id="abonos-error-correo">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <button type="submit" class="btn btn-sm btn-outline-primary">Consultar compra</button>
    </form>
</details>
