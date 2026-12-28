@if($lista->isEmpty())
    <div class="text-center text-muted py-5">
        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
        No se encontraron reingresos con los filtros seleccionados.
    </div>
@else
    <div class="resumen">
        <div><span class="field-label">Reingresos</span><b>{{ number_format($lista->count()) }}</b></div>
        <div><span class="field-label">Unidades reingresadas</span><b>{{ number_format($totalCantidad) }}</b></div>
        <div><span class="field-label">Valor reingresado</span><b class="text-success">${{ number_format($totalDinero, 2) }}</b></div>
    </div>

    <div class="table-responsive">
        <table id="tabla" class="table table-bordered tabla-azul" style="width: 100%">
            <thead>
            <tr>
                <th>Fecha</th>
                <th>Proyecto</th>
                <th>Material</th>
                <th class="text-right">Cantidad</th>
                <th class="text-right">Precio Unit.</th>
                <th class="text-right">Total</th>
                <th>Salida</th>
                <th>Justificación</th>
                <th class="text-center">Opciones</th>
            </tr>
            </thead>
            <tbody>
            @foreach($lista as $fila)
                <tr>
                    <td class="text-nowrap" data-order="{{ $fila->fecha }}">{{ $fila->fecha_fmt }}</td>
                    <td class="celda-proyecto">{{ $fila->proyecto }}</td>
                    <td class="celda-material">{{ $fila->material }}</td>
                    <td class="text-right" data-order="{{ $fila->cantidad }}" data-search="{{ $fila->cantidad }} {{ $fila->medida }}">{{ number_format($fila->cantidad) }}<br><small class="text-muted">{{ $fila->medida }}</small></td>
                    <td class="text-right text-nowrap" data-order="{{ $fila->precio }}">${{ preg_replace('/(\.\d\d)0+$|(\.\d\d\d)0$/', '$1$2', number_format($fila->precio, 4)) }}</td>
                    <td class="text-right text-nowrap" data-order="{{ $fila->total }}">${{ number_format($fila->total, 2) }}</td>
                    <td class="text-nowrap" data-order="{{ $fila->fecha_salida }}" data-search="{{ $fila->fecha_salida_fmt }} #{{ $fila->id_salida }}">{{ $fila->fecha_salida_fmt }}<br><small class="text-muted">#{{ $fila->id_salida }}</small></td>
                    <td class="celda-descripcion">{{ $fila->justificacion }}</td>
                    <td class="text-center text-nowrap">
                        @if($fila->url_archivo)
                            <a href="{{ $fila->url_archivo }}" target="_blank" rel="noopener" title="Ver el documento de respaldo" class="btn btn-info btn-xs">
                                <i class="fas {{ $fila->es_pdf ? 'fa-file-pdf' : 'fa-image' }}"></i> Ver
                            </a>
                        @endif
                        @if(!$fila->puede_editar)
                            <button type="button" class="btn btn-secondary btn-xs" onclick="avisar('Proyecto cerrado', this.dataset.motivo)"
                                    data-motivo="El proyecto ya fue cerrado y este reingreso forma parte del cierre: no se puede editar ni borrar.">
                                <i class="fas fa-lock"></i> Cerrado
                            </button>
                        @else
                            <button type="button" class="btn btn-primary btn-xs" onclick="modalEditar({{ $fila->id }})">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            @if($fila->motivo)
                                <button type="button" class="btn btn-secondary btn-xs" title="Ver por qué no se puede borrar"
                                        data-motivo="{{ $fila->motivo }}" onclick="avisar('No se puede borrar', this.dataset.motivo)">
                                    <i class="fas fa-lock"></i> Borrar
                                </button>
                            @else
                                <button type="button" class="btn btn-danger btn-xs" onclick="eliminar(this)"
                                        data-id="{{ $fila->id }}" data-material="{{ $fila->material }}" data-cantidad="{{ $fila->cantidad }}"
                                        data-documento="{{ $fila->archivo ? 1 : 0 }}">
                                    <i class="fas fa-trash"></i> Borrar
                                </button>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
