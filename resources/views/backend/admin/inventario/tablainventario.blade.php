<div class="table-responsive">
    <table id="tabla" data-total="{{ number_format($totalMateriales) }}" data-repetidos="{{ $totalRepetidos }}" class="table table-bordered table-hover tabla-azul w-100">
        <thead>
        <tr>
            <th class="columna-ajustada">ID</th>
            <th>Material</th>
            <th class="columna-ajustada">Medida</th>
            <th class="columna-ajustada">Cantidad</th>
            <th>Objeto Específico</th>
            <th class="columna-ajustada">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @foreach($lista as $dato)
            <tr @if($dato->grupo_repetido) data-repetido="1" data-grupo="{{ $dato->grupo_repetido }}" data-id="{{ $dato->id }}" data-nombre="{{ $dato->nombre }}" data-registros="{{ $dato->registros }}" data-total="{{ $dato->total }}" @endif>
                <td class="text-muted">{{ $dato->id }}</td>
                <td class="celda-material">{{ $dato->nombre }}@if($dato->codigo) <small class="d-block text-muted">Marca: {{ $dato->codigo }}</small>@endif</td>
                <td class="text-nowrap">{{ $dato->medida }}</td>
                <td class="text-right {{ $dato->total > 0 ? 'font-weight-bold' : 'text-muted' }}" data-order="{{ $dato->total }}">{{ number_format($dato->total) }}</td>
                <td class="celda-objeto">{{ $dato->objeto_especifico ? $dato->objeto_especifico->codigo . ' — ' . $dato->objeto_especifico->nombre : 'Sin asignar' }}</td>
                <td class="text-nowrap">
                    @if($dato->grupo_repetido)
                        <button type="button" class="btn btn-warning btn-xs btn-juntar" onclick="abrirJuntar(this)"><i class="fas fa-compress-alt"></i> Juntar</button>
                    @endif
                    @if($dato->sin_entradas)
                        <button type="button" class="btn btn-primary btn-xs" onclick="modalEditar(this)"
                                data-id="{{ $dato->id }}" data-nombre="{{ $dato->nombre }}" data-marca="{{ $dato->codigo }}"
                                data-unidad="{{ $dato->id_medida }}" data-objeto="{{ $dato->id_objespecifico }}">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button type="button" class="btn btn-danger btn-xs" onclick="borrar(this)"
                                data-id="{{ $dato->id }}" data-nombre="{{ $dato->nombre }}">
                            <i class="fas fa-trash"></i> Borrar
                        </button>
                    @else
                        <button type="button" class="btn btn-secondary btn-xs" onclick="explicarBloqueo()"><i class="fas fa-lock"></i> En uso</button>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
