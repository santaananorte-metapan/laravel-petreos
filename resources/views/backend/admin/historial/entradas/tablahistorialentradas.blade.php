@if($arrayEntradas->isEmpty())
    <div class="text-center text-muted py-5">
        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
        No se encontraron entradas con los filtros seleccionados.
    </div>
@else
    <div class="table-responsive">
        <table id="tabla" class="table table-bordered tabla-azul" style="width: 100%">
            <thead>
            <tr>
                <th>Fecha</th>
                <th>Proyecto</th>
                <th>Factura</th>
                <th>Descripción</th>
                <th class="text-right">Materiales</th>
                <th class="text-right">Total</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Opciones</th>
            </tr>
            </thead>
            <tbody>
            @foreach($arrayEntradas as $dato)
                @php $cerrado = $dato->tipoproyecto && $dato->tipoproyecto->transferido == 1; @endphp
                <tr>
                    <td class="text-nowrap" data-order="{{ $dato->fecha }}">{{ $dato->fecha_fmt }}</td>
                    <td class="celda-proyecto">{{ $dato->tipoproyecto->nombre ?? '' }}</td>
                    <td>{{ $dato->factura }}</td>
                    <td class="celda-descripcion">{{ $dato->descripcion }}</td>
                    <td class="text-right">{{ $dato->total_materiales }}</td>
                    <td class="text-right text-nowrap" data-order="{{ $dato->total_dinero }}">${{ number_format($dato->total_dinero, 2) }}</td>
                    <td class="text-center">
                        <span class="badge {{ $cerrado ? 'badge-danger' : 'badge-success' }}">{{ $cerrado ? 'Cerrado' : 'En ejecución' }}</span>
                    </td>
                    <td class="text-center text-nowrap">
                        <button type="button" class="btn btn-info btn-xs" onclick="verDetalle(this)"
                                data-id="{{ $dato->id }}"
                                data-proyecto="{{ $dato->tipoproyecto->nombre ?? '' }}"
                                data-fecha="{{ $dato->fecha_fmt }}"
                                data-cerrado="{{ $cerrado ? 1 : 0 }}">
                            <i class="fas fa-list"></i> Detalle
                        </button>
                        @if(!$cerrado)
                            <a class="btn btn-success btn-xs" href="{{ url('/admin/historial/entradas/extras/' . $dato->id) }}">
                                <i class="fas fa-plus"></i> Extras
                            </a>
                            <button type="button" class="btn btn-primary btn-xs" onclick="modalEditar({{ $dato->id }})">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <button type="button" class="btn btn-danger btn-xs" onclick="eliminar({{ $dato->id }})">
                                <i class="fas fa-trash"></i> Borrar
                            </button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
