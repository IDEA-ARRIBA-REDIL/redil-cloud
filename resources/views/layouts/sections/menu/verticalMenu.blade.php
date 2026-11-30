<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">

    <!-- ! Hide app brand if navbar-full -->
    @if (!isset($navbarFull))
        <div style="padding-left: 20px !important;" class="app-brand mt-5 demo p-0 mb-3">
            <a href="{{ url('/') }}" class="app-brand-link">
                <span class="app-brand-logo demo p-0">
                    @include('_partials.macros', [
                        'configuracion' => \App\Models\Configuracion::find(1),
                        'contexto_logo' => 'menu_general',
                        'width' => '120px'
                    ])
                </span>
            </a>

            <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
                <i class="ti menu-toggle-icon d-none d-xl-block ti-sm align-middle pe-5"></i>
                <i class="ti ti-x d-block d-xl-none ti-sm align-middle pe-2"></i>
            </a>
        </div>
        <div>

        </div>
    @endif

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Menú</span>
        </li>

        @include('layouts.sections.menu.entradasPrincipal', [
            'entradas' => app(\App\Services\MenuPrincipal::class)->paraUsuario(auth()->user()),
        ])
    </ul>
</aside>
