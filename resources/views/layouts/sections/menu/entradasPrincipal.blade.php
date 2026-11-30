@foreach ($entradas as $entrada)
    @php($esGrupo = isset($entrada['hijos']))
    <li @class(['menu-item', 'active' => $entrada['resaltado'], 'open' => $esGrupo && $entrada['resaltado']])>
        <a href="{{ $entrada['url'] }}"
            @class(['menu-link', 'menu-toggle' => $esGrupo, 'active' => ($entrada['destino'] ?? null) === 'inicio'])
            @if ($entrada['nueva_pestana'] ?? false) target="_blank" @endif
            @if ($entrada['externo'] ?? false) rel="noopener noreferrer" @endif
            @if ($entrada['cerrar_sesion'] ?? false)
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
            @endif>
            @if ($entrada['icono'])
                <i class="menu-icon tf-icons ti {{ $entrada['icono'] }}" aria-hidden="true"></i>
            @endif
            <div>{{ $entrada['nombre'] }}</div>
        </a>

        @if ($esGrupo)
            <ul class="menu-sub">
                @include('layouts.sections.menu.entradasPrincipal', ['entradas' => $entrada['hijos']])
            </ul>
        @endif
    </li>
@endforeach
