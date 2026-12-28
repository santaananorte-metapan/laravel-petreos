<table id="tabla" class="table table-bordered table-striped tabla-admin tabla-proyectos mb-0"
       data-vigente="{{ $conteo['vigente'] }}" data-cerrado="{{ $conteo['cerrado'] }}" data-todos="{{ $conteo['todos'] }}">
    <thead>
    <tr>
        <th style="width: 75px">ID</th>
        <th>Proyecto</th>
        <th style="width: 135px">Estado</th>
        <th style="width: 165px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista as $dato)
        <tr>
            <td>{{ $dato->id }}</td>
            <td data-order="{{ $dato->nombre }}">
                <div class="celda-icono">
                    <span class="icono-circulo {{ $dato->transferido ? 'gris' : '' }}"><i class="fas {{ $dato->transferido ? 'fa-folder' : 'fa-folder-open' }}"></i></span>
                    <span class="celda-proyecto">{{ $dato->nombre }}</span>
                </div>
            </td>
            <td data-order="{{ $dato->transferido ? '1'.$dato->fecha_cierre : '0' }}">
                @if($dato->transferido)
                    <span class="badge badge-pill estado cerrado"><i class="fas fa-lock mr-1"></i>Cerrado</span>
                    @if($dato->fecha_cierre)
                        <small class="d-block text-muted mt-1">{{ date('d/m/Y', strtotime($dato->fecha_cierre)) }}</small>
                    @endif
                @else
                    <span class="badge badge-pill estado vigente"><i class="fas fa-check-circle mr-1"></i>Vigente</span>
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="informacion({{ $dato->id }})" title="Editar el nombre del proyecto">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($borrables->has($dato->id))
                    <button type="button" class="btn btn-danger btn-tabla" onclick="confirmarBorrar({{ $dato->id }}, this)" title="No tiene nada registrado">
                        <i class="fas fa-trash-alt mr-1"></i> Borrar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
