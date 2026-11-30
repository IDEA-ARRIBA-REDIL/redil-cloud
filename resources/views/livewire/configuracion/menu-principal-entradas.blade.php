<ul @class(['list-unstyled d-grid gap-2 mb-0', 'mt-2 ms-3 ms-md-4 ps-3 border-start border-2' => $grupo !== null])
    @if ($grupo !== null) aria-label="Submenús de {{ $grupo }}" @endif
    x-data="listaOrdenableMenu">
    @foreach ($entradas as $indice => $entrada)
        @php
            $enlace = $entrada['enlace'] ?? null;
            $hijos = $entrada['hijos'] ?? [];
        @endphp
        <li wire:key="{{ $enlace ? $entrada['clave'] : 'sistema-'.$entrada['clave'] }}" data-menu-clave="{{ $entrada['clave'] }}">
            <div class="d-flex flex-wrap align-items-center gap-2 rounded border bg-body p-2">
                <span class="btn btn-icon btn-sm text-muted flex-shrink-0" style="cursor: grab; touch-action: none"
                    data-menu-asa aria-hidden="true">
                    <i class="ti ti-grip-vertical"></i>
                </span>
                <div class="flex-grow-1 text-break">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($entrada['icono'])
                            <i class="ti {{ $entrada['icono'] }} text-primary" aria-hidden="true"></i>
                        @endif
                        <span class="fw-semibold">{{ $entrada['nombre'] }}</span>
                        @if ($grupo !== null)
                            <span class="small text-muted">Submenú</span>
                        @elseif ($hijos !== [])
                            <span class="badge bg-label-primary">Grupo</span>
                        @elseif ($enlace)
                            <span class="small text-muted">Enlace propio</span>
                        @endif
                        @unless ($entrada['activo'])
                            <span class="badge bg-label-secondary">Inactivo</span>
                        @endunless
                    </div>
                    @if ($enlace)
                        <small class="d-block text-muted">{{ $enlace->url }}</small>
                        <small class="d-block text-muted">
                            {{ $enlace->visibilidad === \App\Models\EnlaceMenu::TODOS
                                ? 'Visible para todos los usuarios'
                                : ($enlace->roles->pluck('name')->join(', ') ?: 'Ningún rol disponible') }}
                        </small>
                    @endif
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1 ms-auto">
                    <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Subir"
                        aria-label="Subir {{ $entrada['nombre'] }}" @disabled($loop->first)
                        @unless ($loop->first)
                            wire:click="moverEntrada(@js($entrada['clave']), @js($entradas[$indice - 1]['clave']), false)"
                            wire:loading.attr="disabled" wire:target="moverEntrada"
                        @endunless>
                        <i class="ti ti-chevron-up" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Bajar"
                        aria-label="Bajar {{ $entrada['nombre'] }}" @disabled($loop->last)
                        @unless ($loop->last)
                            wire:click="moverEntrada(@js($entrada['clave']), @js($entradas[$indice + 1]['clave']), true)"
                            wire:loading.attr="disabled" wire:target="moverEntrada"
                        @endunless>
                        <i class="ti ti-chevron-down" aria-hidden="true"></i>
                    </button>
                    @if ($enlace)
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editarEnlace({{ $enlace->id }})">Editar</button>
                        <button type="button" class="btn btn-icon btn-sm btn-text-danger" title="Eliminar enlace"
                            aria-label="Eliminar {{ $entrada['nombre'] }}" wire:click="eliminarEnlace({{ $enlace->id }})"
                            wire:confirm="¿Eliminar este enlace del menú?">
                            <i class="ti ti-trash" aria-hidden="true"></i>
                        </button>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editarSistema(@js($entrada['clave']))">Editar</button>
                        @if ($entrada['personalizada'])
                            <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Restaurar predeterminado"
                                aria-label="Restaurar valor predeterminado de {{ $entrada['nombre'] }}"
                                wire:click="restaurarSistema(@js($entrada['clave']))">
                                <i class="ti ti-restore" aria-hidden="true"></i>
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            @if ($hijos !== [])
                @include('livewire.configuracion.menu-principal-entradas', ['entradas' => $hijos, 'grupo' => $entrada['nombre']])
            @endif
        </li>
    @endforeach
</ul>
