<div class="{{ $claseColumnas }}" id="contenedor-calendario-actividades">
    @if ($tienePermiso)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-label-primary rounded-3 p-2">
                    <i class="ti ti-calendar-event ti-sm"></i>
                </span>
                <div>
                    <h5 class="text-black fw-bold mb-0">Calendario de Actividades</h5>
                    <small class="text-muted d-none d-sm-block">Explora los próximos eventos por mes, semana, día o lista</small>
                </div>
            </div>
            @if(auth()->check() && auth()->user()->can('actividades.subitem_nueva_actividad'))
                <a href="{{ route('actividades.nueva') }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                    <i class="ti ti-plus me-1"></i> Nueva Actividad
                </a>
            @endif
        </div>

        <div class="card border shadow-sm overflow-hidden dashboard-calendar-card">
            <div class="dashboard-calendar-grid">
                <!-- Barra de Filtros del Calendario -->
                <aside class="dashboard-calendar-sidebar" id="app-calendar-sidebar-dashboard">
                    <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                        <span class="text-muted text-uppercase fw-semibold small letter-spacing-1">
                            <i class="ti ti-filter me-1"></i> Filtros
                        </span>
                        <button
                            class="btn btn-xs btn-outline-secondary rounded-pill d-lg-none"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseFiltrosCalendario"
                            aria-expanded="false"
                            aria-controls="collapseFiltrosCalendario"
                        >
                            Categorías
                        </button>
                    </div>

                    <div class="collapse d-lg-block" id="collapseFiltrosCalendario">
                        <div class="p-3">
                            <div class="form-check dashboard-filter-item dashboard-filter-all mb-2">
                                <input class="form-check-input select-all" type="checkbox" id="dashboardCalendarSelectAll" data-value="all" checked>
                                <label class="form-check-label fw-semibold text-black" for="dashboardCalendarSelectAll">Ver Todas</label>
                            </div>

                            <div class="text-muted small fw-semibold mt-3 mb-2">Por Categoría:</div>
                            <div class="dashboard-filter-list">
                                @forelse($tagsGenerales as $tag)
                                    <div class="form-check dashboard-filter-item">
                                        <input class="form-check-input input-filter-calendario" type="checkbox" id="calendar-select-{{ $tag['id'] }}" data-value="{{ $tag['id'] }}" checked>
                                        <label class="form-check-label" for="calendar-select-{{ $tag['id'] }}">{{ $tag['nombre'] }}</label>
                                    </div>
                                @empty
                                    <div class="text-muted small fst-italic">No hay categorías asociadas a tus actividades.</div>
                                @endforelse

                                <div class="form-check form-check-secondary dashboard-filter-item">
                                    <input class="form-check-input input-filter-calendario" type="checkbox" id="calendar-select-others" data-value="0" checked>
                                    <label class="form-check-label text-muted" for="calendar-select-others">Sin Categoría (Otros)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>
                <!-- /Barra de Filtros -->

                <!-- Contenedor del Calendario -->
                <div class="dashboard-calendar-main">
                    <div class="p-2 p-sm-3 p-xl-4">
                        <div id="calendar-dashboard" wire:ignore></div>
                    </div>
                </div>
                <!-- /Contenedor del Calendario -->
            </div>
        </div>

        <style>
            .dashboard-calendar-card {
                border-radius: 0.75rem;
                background-color: #fff;
            }
            .dashboard-calendar-grid {
                display: grid;
                grid-template-columns: 240px minmax(0, 1fr);
                align-items: stretch;
            }
            .dashboard-calendar-sidebar {
                background-color: #fafafc;
                border-right: 1px solid rgba(0, 0, 0, 0.08);
                min-width: 0;
            }
            .dashboard-calendar-main {
                min-width: 0;
                overflow: hidden;
            }
            .dashboard-filter-list {
                display: flex;
                flex-direction: column;
                gap: 0.45rem;
            }
            .dashboard-filter-item {
                margin-bottom: 0;
                padding: 0.25rem 0.4rem;
                border-radius: 0.375rem;
                transition: background-color 0.15s ease;
            }
            .dashboard-filter-item:hover {
                background-color: rgba(0, 0, 0, 0.035);
            }
            .dashboard-calendar-card .fc {
                width: 100%;
                max-width: 100%;
            }
            .dashboard-calendar-card .fc .fc-view-harness {
                margin: 0 !important;
            }
            .dashboard-calendar-card .fc-view-container {
                margin: 0 !important;
            }
            .dashboard-calendar-card .fc-scrollgrid {
                border-left: 1px solid rgba(0, 0, 0, 0.08) !important;
                border-right: 1px solid rgba(0, 0, 0, 0.08) !important;
                border-radius: 0.5rem;
                overflow: hidden;
                width: 100% !important;
            }
            .dashboard-calendar-card .fc-header-toolbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                margin-bottom: 1rem !important;
            }
            .dashboard-calendar-card .fc-toolbar-title {
                font-size: 1.2rem !important;
                font-weight: 600 !important;
                text-transform: capitalize;
            }
            .dashboard-calendar-card .fc-daygrid-day-frame {
                min-height: 68px !important;
                overflow: hidden !important;
            }
            .dashboard-calendar-card .fc-daygrid-day-top {
                display: flex !important;
                flex-direction: row-reverse !important;
                justify-content: flex-start !important;
                padding: 4px 6px !important;
            }
            .dashboard-calendar-card .fc-daygrid-day-number {
                float: none !important;
                padding: 2px 5px !important;
                font-size: 0.82rem !important;
                line-height: 1.2 !important;
                font-weight: 500 !important;
                display: inline-block !important;
            }
            .dashboard-calendar-card .fc-event {
                border-radius: 6px !important;
                padding: 2px 6px !important;
                font-size: 0.78rem !important;
                cursor: pointer;
                border: none !important;
            }

            /* Pantallas medianas y tabletas (< 992px): filtros horizontales compactos arriba */
            @media (max-width: 991.98px) {
                .dashboard-calendar-grid {
                    grid-template-columns: 1fr;
                }
                .dashboard-calendar-sidebar {
                    border-right: none;
                    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
                }
                .dashboard-filter-list {
                    flex-direction: row;
                    flex-wrap: wrap;
                    gap: 0.5rem 1rem;
                }
                .dashboard-calendar-card .fc-daygrid-day-frame {
                    min-height: 54px !important;
                }
            }

            /* Móviles (< 768px): barra de herramientas apilada limpiamente sin desbordes */
            @media (max-width: 767.98px) {
                .dashboard-calendar-card .fc-header-toolbar {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 0.5rem;
                }
                .dashboard-calendar-card .fc-toolbar-chunk {
                    display: flex;
                    justify-content: center;
                    flex-wrap: wrap;
                    gap: 0.25rem;
                }
                .dashboard-calendar-card .fc-toolbar-chunk:first-child {
                    justify-content: space-between;
                }
                .dashboard-calendar-card .fc-toolbar-title {
                    font-size: 1.05rem !important;
                    text-align: center;
                }
                .dashboard-calendar-card .fc-button {
                    padding: 0.3rem 0.6rem !important;
                    font-size: 0.78rem !important;
                }
                .dashboard-calendar-card .fc-col-header-cell-cushion {
                    padding: 5px 2px !important;
                    font-size: 0.74rem !important;
                }
                .dashboard-calendar-card .fc-daygrid-day-number {
                    padding: 1px 3px !important;
                    font-size: 0.74rem !important;
                }
                .dashboard-calendar-card .fc-daygrid-day-frame {
                    min-height: 44px !important;
                }
            }
        </style>

        @script
        <script>
            let calendarInstanceDashboard = null;
            let calendarResizeObserverDashboard = null;

            function inicializarCalendarioDashboard() {
                const calendarEl = document.getElementById('calendar-dashboard');
                if (!calendarEl || typeof Calendar === 'undefined') {
                    return;
                }

                if (calendarInstanceDashboard) {
                    calendarInstanceDashboard.destroy();
                }

                const actividadesOriginales = @json($arrayActividades);

                // Función que filtra los eventos en base a los checkboxes seleccionados
                function getActividadesFiltradasDashboard() {
                    const seleccionados = Array.from(document.querySelectorAll('.input-filter-calendario:checked'))
                        .map(cb => cb.getAttribute('data-value'));
                    const selectAllEl = document.getElementById('dashboardCalendarSelectAll');
                    const verTodo = selectAllEl ? selectAllEl.checked : false;

                    if (verTodo) {
                        return actividadesOriginales;
                    }

                    return actividadesOriginales.filter(function(event) {
                        const eventTags = (event.extendedProps && event.extendedProps.tags) || [];

                        // 1. Caso: "Sin Categoría" (valor '0') y evento sin tags
                        if (seleccionados.includes('0') && eventTags.length === 0) {
                            return true;
                        }

                        // 2. Caso: Algún tag coincide con los seleccionados
                        return eventTags.some(tag => seleccionados.includes(tag.toString()));
                    });
                }

                const esMovil = window.innerWidth < 576;

                calendarInstanceDashboard = new Calendar(calendarEl, {
                    plugins: [dayGridPlugin, interactionPlugin, listPlugin, timegridPlugin],
                    initialView: esMovil ? 'listMonth' : 'dayGridMonth',
                    height: 'auto',
                    dayMaxEvents: esMovil ? 2 : 3,
                    headerToolbar: {
                        start: 'prev,next today',
                        center: 'title',
                        end: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
                    },
                    buttonText: {
                        today: 'Hoy',
                        month: 'Mes',
                        week: 'Semana',
                        day: 'Día',
                        list: 'Lista'
                    },
                    initialDate: new Date(),
                    navLinks: true,
                    events: function(info, successCallback, failureCallback) {
                        successCallback(getActividadesFiltradasDashboard());
                    },
                    editable: false,
                    selectable: false,
                    locale: 'es',
                    eventClick: function(info) {
                        const idActividad = info.event.id;
                        if (idActividad) {
                            window.location.href = '/actividades/' + idActividad + '/perfil';
                        }
                    }
                });

                calendarInstanceDashboard.render();

                // Recalcular tamaño cuando cambia el ancho del contenedor (ej. colapsar menú lateral)
                if (calendarResizeObserverDashboard) {
                    calendarResizeObserverDashboard.disconnect();
                }
                if (typeof ResizeObserver !== 'undefined') {
                    calendarResizeObserverDashboard = new ResizeObserver(() => {
                        if (calendarInstanceDashboard) {
                            calendarInstanceDashboard.updateSize();
                        }
                    });
                    calendarResizeObserverDashboard.observe(calendarEl);
                }

                // Escuchar cambios en los filtros de checkboxes
                const filtrosCheckboxes = document.querySelectorAll('.input-filter-calendario, #dashboardCalendarSelectAll');
                filtrosCheckboxes.forEach(el => {
                    el.addEventListener('change', function() {
                        const selectAllEl = document.getElementById('dashboardCalendarSelectAll');
                        const inputs = Array.from(document.querySelectorAll('.input-filter-calendario'));
                        if (this.id === 'dashboardCalendarSelectAll') {
                            inputs.forEach(cb => cb.checked = this.checked);
                        } else if (selectAllEl) {
                            selectAllEl.checked = inputs.every(cb => cb.checked);
                        }
                        if (calendarInstanceDashboard) {
                            calendarInstanceDashboard.refetchEvents();
                        }
                    });
                });
            }

            // Inicializar cuando el DOM y scripts estén listos
            setTimeout(() => {
                inicializarCalendarioDashboard();
            }, 200);

            // Re-renderizar si Livewire navega con SPA
            document.addEventListener('livewire:navigated', () => {
                setTimeout(inicializarCalendarioDashboard, 200);
            });
        </script>
        @endscript
    @endif
</div>
