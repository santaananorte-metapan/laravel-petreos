<div class="table-responsive">
    <table id="tabla" class="table table-bordered table-hover tabla-azul w-100">
        <thead>
        <tr>
            <th>Medida</th>
            <th class="columna-ajustada text-right">Materiales que la usan</th>
            <th class="columna-ajustada">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @foreach($lista as $dato)
            <tr>
                <td class="font-weight-bold">{{ $dato->nombre }}</td>
                <td class="text-right" data-order="{{ $dato->total_materiales }}" data-search="{{ $dato->total_materiales ?: 'Sin uso' }}">
                    @if($dato->total_materiales > 0)
                        {{ number_format($dato->total_materiales) }}
                    @else
                        <span class="text-muted">Sin uso</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    @if($dato->total_materiales > 0)
                        <button type="button" class="btn btn-secondary btn-xs" data-nombre="{{ $dato->nombre }}"
                                data-total="{{ number_format($dato->total_materiales) }}" onclick="explicarBloqueo(this)">
                            <i class="fas fa-lock"></i> En uso
                        </button>
                    @else
                        <button type="button" class="btn btn-primary btn-xs" data-id="{{ $dato->id }}"
                                data-nombre="{{ $dato->nombre }}" onclick="modalEditar(this)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button type="button" class="btn btn-danger btn-xs" data-id="{{ $dato->id }}"
                                data-nombre="{{ $dato->nombre }}" onclick="borrar(this)">
                            <i class="fas fa-trash"></i> Borrar
                        </button>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
