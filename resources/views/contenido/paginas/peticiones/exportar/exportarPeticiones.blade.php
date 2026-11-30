<style>
table, th, td {
border: 1px solid blue;
}
</style>

<table>
    <thead>
      <tr>
          @foreach($camposPeticiones as $campo)
            <th><b>{{ $campo->nombre }}</b></th>
          @endforeach
        </tr>
    </thead>
    <tbody>

    @foreach($peticiones as $peticion)
      <tr>
        @foreach($camposPeticiones as $campo)
          @switch($campo->value)
            @case('nombre_solicitante')
              <td>{{ $peticion->nombre_solicitante }}</td>
              @break

            @case('email_solicitante')
              <td>{{ $peticion->email_solicitante }}</td>
              @break

            @case('telefono_solicitante')
              <td>{{ $peticion->telefono_solicitante }}</td>
              @break

            @case('genero_solicitante')
              <td>{{ $peticion->genero_solicitante }}</td>
              @break

            @case('pais_id')
              <td>{{ $peticion->paisNombre }}</td>
              @break

            @case('autor_creacion_id')
              <td>{{ $peticion->usuarioCreacion }}</td>
              @break

            @case('asignado_a')
              <td>{{ $peticion->asignado_a }}</td>
              @break

            @case('tipo_peticion_id')
              <td>{{ $peticion->tipoPeticion->nombre ?? 'Sin especificar' }}</td>
              @break

            @case('estado')
              <td>{{ $peticion->estado }}</td>
              @break

            @case('descripcion')
              <td>{{ $peticion->descripcion }}</td>
              @break

            @case('fecha')
              <td>{{ $peticion->fecha }}</td>
              @break

            @case('ciudad')
              <td>{{ $peticion->ciudad ?? 'Sin dato' }}</td>
              @break

            @case('formulario_usuario_id')
              <td>{{ $peticion->formularioUsuario ? ($peticion->formularioUsuario->titulo ?? $peticion->formularioUsuario->nombre) : 'N/A' }}</td>
              @break

            @case('desea_pertenecer_iglesia')
              <td>{{ empty($peticion->user_id) ? ($peticion->desea_pertenecer_iglesia ? 'Sí' : 'No') : 'N/A' }}</td>
              @break

            @case('sede_id')
              <td>{{ $peticion->nombreSede ?? 'N/A' }}</td>
              @break
          @endswitch
        @endforeach
      </tr>
    @endforeach
    </tbody>
</table>
