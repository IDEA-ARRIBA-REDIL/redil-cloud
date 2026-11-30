<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 mb-0">Personalización del menú</h1>
        <a href="{{ route('configuracion.index') }}" class="btn btn-outline-secondary">
            <i class="ti ti-arrow-left me-1" aria-hidden="true"></i> Volver a Configuración
        </a>
    </div>

    @if (session('menu_principal_estado'))
        <div class="alert alert-success" role="status">{{ session('menu_principal_estado') }}</div>
    @endif

    <div class="input-group mb-4">
        <label for="buscar-entrada-menu" class="visually-hidden">Buscar en el menú</label>
        <span class="input-group-text"><i class="ti ti-search" aria-hidden="true"></i></span>
        <input id="buscar-entrada-menu" type="search" class="form-control"
            wire:model.live.debounce.300ms="busqueda" placeholder="Buscar una entrada o enlace por nombre…">
    </div>

    <section class="card" aria-labelledby="orden-menu-titulo">
        <div class="card-header d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <h2 id="orden-menu-titulo" class="h5 mb-1">Orden del menú</h2>
                <p class="small text-muted mb-0">Arrastra desde el asa. Los submenús se mueven dentro de su grupo.</p>
            </div>
            <button type="button" class="btn btn-primary" wire:click="editarEnlace">
                <i class="ti ti-plus me-1" aria-hidden="true"></i> Nuevo enlace
            </button>
        </div>

        <div class="card-body pt-0">
            <div aria-live="polite" class="small">
                <p class="text-muted mb-2" wire:loading.block wire:target="moverEntrada">Guardando orden…</p>
                @if ($mensajeOrden)
                    <p class="text-success mb-2" wire:loading.remove wire:target="moverEntrada">{{ $mensajeOrden }}</p>
                @endif
            </div>
            @error('ordenMenu')
                <p class="small text-danger mb-2" role="alert">{{ $message }}</p>
            @enderror

            @if ($entradas === [])
                <p class="text-muted mb-0">Ninguna entrada ni enlace coincide con la búsqueda.</p>
            @else
                @include('livewire.configuracion.menu-principal-entradas', ['entradas' => $entradas, 'grupo' => null])
            @endif
        </div>
    </section>

    @if ($modo)
        <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="editar-menu-titulo"
            x-data x-trap.inert.noscroll="true" x-on:keydown.escape.window="$wire.cancelar()">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" wire:submit="guardar" novalidate>
                    <div class="modal-header">
                        <h2 id="editar-menu-titulo" class="modal-title h5">
                            {{ $modo === 'sistema' ? 'Editar entrada del sistema' : ($enlaceId ? 'Editar enlace propio' : 'Nuevo enlace propio') }}
                        </h2>
                        <button type="button" class="btn-close" aria-label="Cerrar" wire:click="cancelar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="menu-nombre">Nombre</label>
                            <input id="menu-nombre" type="text" class="form-control" wire:model="nombre" maxlength="120"
                                @if ($modo === 'sistema') placeholder="Usar el nombre predeterminado" @endif>
                            @error('nombre') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="menu-icono">Ícono</label>
                            <div class="input-group">
                                <span class="input-group-text" aria-hidden="true"><i class="ti {{ isset($iconos[$icono]) ? $icono : 'ti-link' }}"></i></span>
                                <select id="menu-icono" class="form-select" wire:model.live="icono">
                                    @if ($modo === 'sistema')
                                        <option value="">Predeterminado</option>
                                    @endif
                                    @foreach ($iconos as $clase => $etiqueta)
                                        <option value="{{ $clase }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('icono') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="menu-orden">Orden</label>
                            <input id="menu-orden" type="number" min="0" step="1" class="form-control" wire:model="orden"
                                @if ($modo === 'sistema') placeholder="Usar el orden predeterminado" @endif>
                            @error('orden') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input id="menu-activo" type="checkbox" class="form-check-input" wire:model="activo" @disabled($protegido)>
                            <label class="form-check-label" for="menu-activo">Activo</label>
                            @if ($protegido)
                                <div class="form-text">Configuración queda disponible para restaurar el menú.</div>
                            @endif
                        </div>
                        @if ($modo === 'enlace')
                            <div class="mb-3">
                                <label class="form-label" for="menu-url">URL</label>
                                <input id="menu-url" type="url" class="form-control" wire:model="url" placeholder="https://" maxlength="2048">
                                <div class="form-text">El enlace se abre en una pestaña nueva.</div>
                                @error('url') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="menu-visibilidad">Visible para</label>
                                <select id="menu-visibilidad" class="form-select mb-2" wire:model.live="visibilidad">
                                    <option value="todos">Todos los usuarios autenticados</option>
                                    <option value="roles">Roles seleccionados</option>
                                </select>
                                @if ($visibilidad === 'roles')
                                    <fieldset class="border rounded p-3 overflow-auto" style="max-height: 12rem">
                                        <legend class="visually-hidden">Roles que pueden ver el enlace</legend>
                                        @foreach ($roles as $rol)
                                            <div class="form-check" wire:key="menu-rol-{{ $rol->id }}">
                                                <input id="menu-rol-{{ $rol->id }}" type="checkbox" class="form-check-input" wire:model="rolesSeleccionados" value="{{ $rol->id }}">
                                                <label for="menu-rol-{{ $rol->id }}" class="form-check-label">{{ $rol->name }}</label>
                                            </div>
                                        @endforeach
                                    </fieldset>
                                    @error('rolesSeleccionados') <div class="text-danger small">{{ $message }}</div> @enderror
                                    @if ($errors->has('rolesSeleccionados.*'))
                                        <div class="text-danger small">{{ $errors->first('rolesSeleccionados.*') }}</div>
                                    @endif
                                @endif
                                @error('visibilidad') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="cancelar">Cancelar</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="guardar">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="modal-backdrop show"></div>
    @endif
</div>

@script
<script>
    Alpine.data('listaOrdenableMenu', () => {
        let sortable;

        return {
            init() {
                const lista = this.$el;
                const wire = this.$wire;

                this.$nextTick(() => {
                    if (!lista.isConnected || !window.Sortable) {
                        return;
                    }

                    sortable = window.Sortable.create(lista, {
                        draggable: '> [data-menu-clave]',
                        handle: '[data-menu-asa]',
                        animation: 150,
                        ghostClass: 'opacity-25',
                        onEnd({ item, oldIndex, newIndex }) {
                            if (oldIndex === newIndex) {
                                return;
                            }

                            const despues = newIndex > oldIndex;
                            const referencia = despues ? item.previousElementSibling : item.nextElementSibling;
                            const hermanos = Array.from(lista.children).filter(elemento => elemento !== item);
                            lista.insertBefore(item, hermanos[oldIndex] ?? null);

                            if (!referencia) {
                                return;
                            }

                            sortable.option('disabled', true);
                            const habilitar = () => {
                                if (lista.isConnected) {
                                    sortable.option('disabled', false);
                                }
                            };
                            wire.moverEntrada(item.dataset.menuClave, referencia.dataset.menuClave, despues)
                                .then(habilitar, habilitar);
                        }
                    });
                });
            },

            destroy() {
                sortable?.destroy();
            }
        };
    });
</script>
@endscript
