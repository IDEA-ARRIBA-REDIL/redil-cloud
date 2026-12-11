@foreach ($camposFormulario ?? [] as $campoAdicional)
    @php
        $idCampo = 'abono-campo-adicional-' . $campoAdicional->id;
        $campo = 'camposAdicionales.' . $campoAdicional->id;
        $valor = ($wire ?? false) ? ($camposAdicionales[$campoAdicional->id] ?? null) : old($campo, $adicionalesGuardados[$campoAdicional->id] ?? null);
    @endphp
    <div class="{{ $claseCampo ?? 'mb-3' }}" wire:key="{{ $idCampo }}">
        <label class="form-label fw-semibold" for="{{ $idCampo }}">
            {{ $campoAdicional->nombre }} @if ($campoAdicional->obligatorio)<span class="text-danger">*</span>@endif
        </label>
        <input id="{{ $idCampo }}" name="camposAdicionales[{{ $campoAdicional->id }}]" type="text" maxlength="100"
            class="form-control @error($campo) is-invalid @enderror" value="{{ is_scalar($valor) ? $valor : '' }}"
            @if ($wire ?? false) wire:model="{{ $campo }}" @endif @required($campoAdicional->obligatorio)>
        @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endforeach
@foreach ($elementos as $elemento)
    @php
        $tipo = $elemento->tipoElemento->clase;
        $campo = 'respuestas.' . $elemento->id;
        $nombre = 'respuestas[' . $elemento->id . ']';
        $esArchivo = in_array($tipo, ['archivo', 'imagen'], true);
        $valor = ($wire ?? false) && !$esArchivo
            ? ($respuestas[$elemento->id] ?? null)
            : old($campo, ($guardadas ?? collect())->get($elemento->id)?->setRelation('elemento', $elemento)->valorParaFormulario());
        $valor = match (true) {
            $tipo === 'multiple_respuesta' => array_map('strval', array_filter((array) $valor, 'is_scalar')),
            is_bool($valor) => (string) (int) $valor,
            is_scalar($valor) => $valor,
            default => null,
        };
        $idCampo = 'abono-pregunta-' . $elemento->id;
    @endphp
    @if ($tipo === 'encabezado')
        <div class="col-12 border-bottom pb-2" wire:key="{{ $idCampo }}">
            <h3 class="h5 fw-semibold mb-1">{{ $elemento->titulo }}</h3>
            @if (filled($elemento->descripcion))
                <p class="text-body-secondary small mb-0">{{ $elemento->descripcion }}</p>
            @endif
        </div>
        @continue
    @endif
    <div class="{{ $claseCampo ?? 'mb-3' }}" wire:key="{{ $idCampo }}">
        <label for="{{ $idCampo }}" class="form-label fw-semibold">
            {{ $elemento->titulo }} @if ($elemento->required)<span class="text-danger">*</span>@endif
        </label>
        @if (filled($elemento->descripcion))
            <p class="text-body-secondary small mb-2">{{ $elemento->descripcion }}</p>
        @endif
        @if ($tipo === 'larga')
            <textarea id="{{ $idCampo }}" name="{{ $nombre }}" @if($wire ?? false) wire:model="{{ $campo }}" @endif class="form-control">{{ $valor }}</textarea>
        @elseif (in_array($tipo, ['si_no', 'unica_respuesta'], true))
            <select id="{{ $idCampo }}" name="{{ $nombre }}" @if($wire ?? false) wire:model="{{ $campo }}" @endif class="form-select">
                <option value="">Selecciona</option>
                @if ($tipo === 'si_no')
                    <option value="1" @selected($valor !== null && (string) $valor === '1')>Sí</option>
                    <option value="0" @selected($valor !== null && (string) $valor === '0')>No</option>
                @else
                    @foreach ($elemento->opciones as $opcion)
                        <option value="{{ $opcion->id }}" @selected((string) $valor === (string) $opcion->id)>{{ $opcion->valor_texto }}</option>
                    @endforeach
                @endif
            </select>
        @elseif ($tipo === 'multiple_respuesta')
            @foreach ($elemento->opciones as $opcion)
                <label class="form-check">
                    <input type="checkbox" class="form-check-input" name="{{ $nombre }}[]" value="{{ $opcion->id }}"
                        @if($wire ?? false) wire:model="{{ $campo }}" @endif @checked(in_array((string) $opcion->id, $valor, true))>
                    {{ $opcion->valor_texto }}
                </label>
            @endforeach
        @elseif ($esArchivo)
            <input id="{{ $idCampo }}" name="{{ $nombre }}" type="file" @if($wire ?? false) wire:model="{{ $campo }}" @endif
                class="form-control" accept="{{ $tipo === 'imagen' ? 'image/*' : '.pdf,.doc,.docx' }}">
            @if (filled($valor))
                <div class="form-text">Hay un archivo guardado. Puedes cargar uno nuevo para reemplazarlo.</div>
            @endif
        @else
            <input id="{{ $idCampo }}" name="{{ $nombre }}" value="{{ $valor }}" @if($wire ?? false) wire:model="{{ $campo }}" @endif
                type="{{ match ($tipo) { 'fecha' => 'date', 'numero', 'moneda' => 'number', default => 'text' } }}"
                @if($tipo === 'moneda') step="0.01" @endif class="form-control">
        @endif
        @error($campo)<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
@endforeach
