<div class="table-responsive">
<table id="tabla" class="table table-bordered table-hover tabla-azul w-100">
    <thead>
    <tr>
        <th style="width:8%">Código</th>
        <th>Nombre</th>
        <th class="columna-opciones">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista as $dato)
        <tr>
            <td>{{ $dato->codigo }}</td>
            <td>{{ $dato->nombre }}</td>
            <td class="text-nowrap">
                <a class="btn btn-info btn-xs btn-nivel" href="{{ route('admin.objetoespecifico.index', ['cuenta' => $dato->id]) }}">
                    <i class="fas fa-list"></i>&nbsp;Objetos específicos ({{ $dato->objetos_especificos_count }})
                </a>
                <button type="button" class="btn btn-primary btn-xs"
                        onclick="informacion({{ $dato->id }})">
                    <i class="fas fa-edit"></i>&nbsp; Editar
                </button>
                @if($dato->objetos_especificos_count == 0)
                    <button type="button" class="btn btn-danger btn-xs"
                            onclick="borrar({{ $dato->id }})">
                        <i class="fas fa-trash"></i>&nbsp;Borrar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
