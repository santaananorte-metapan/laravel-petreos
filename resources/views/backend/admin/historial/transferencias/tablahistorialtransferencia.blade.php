@if($arrayTransferencias->isEmpty())
    <div class="text-center text-muted py-5">
        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
        No se encontraron transferencias con los filtros seleccionados.
    </div>
@else
    <div class="table-responsive">
        <table id="tabla" class="table table-bordered tabla-azul" style="width: 100%">
            <thead>
            <tr>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Destino</th>
                <th class="text-center">
                    Tipo
                    {{-- stopPropagation: que el clic no ordene la columna --}}
                    <button type="button" class="btn btn-link p-0 text-white align-baseline" style="font-size: 12px; line-height: 1" title="¿Qué significa cada tipo?" aria-label="¿Qué significa cada tipo?"
                            onclick="event.stopPropagation(); $('#modalAyudaTipo').modal('show');" onkeypress="event.stopPropagation()">
                        <i class="fas fa-question-circle"></i>
                    </button>
                </th>
                <th>Descripción</th>
                <th class="text-right">Materiales</th>
                <th class="text-right">Total</th>
                <th class="text-center">Opciones</th>
            </tr>
            </thead>
            <tbody>
            @foreach($arrayTransferencias as $dato)
                @php
                    $cierre  = $dato->tipo_salida === 'snapshot';
                    $destino = $cierre ? '—' : $dato->nombre_destino;
                @endphp
                <tr>
                    <td class="text-nowrap" data-order="{{ $dato->fecha }}">{{ $dato->fecha_fmt }}</td>
                    <td class="celda-proyecto">{{ $dato->nombre_origen }}</td>
                    <td class="celda-proyecto">{{ $destino }}</td>
                    <td class="text-center">
                        @if($cierre)
                            <span class="badge badge-secondary" title="Materiales sobrantes al momento de cerrar el proyecto">Cierre de proyecto</span>
                        @elseif($dato->tipo_salida === 'general')
                            <span class="badge badge-warning">{{ $dato->es_reserva ? 'Reserva a salida general' : 'Salida general' }}</span>
                        @elseif($dato->es_reserva)
                            <span class="badge badge-info">Reserva a proyecto</span>
                        @else
                            <span class="badge badge-success">Transferencia directa</span>
                        @endif
                    </td>
                    <td class="celda-descripcion">{{ $dato->descripcion }}</td>
                    <td class="text-right">{{ $dato->total_materiales }}</td>
                    <td class="text-right text-nowrap" data-order="{{ $dato->total_dinero }}">${{ number_format($dato->total_dinero, 2) }}</td>
                    <td class="text-center text-nowrap">
                        <button type="button" class="btn btn-info btn-xs" onclick="verDetalle(this)"
                                data-id="{{ $dato->id }}"
                                data-origen="{{ $dato->nombre_origen }}"
                                data-destino="{{ $cierre ? '' : $destino }}"
                                data-fecha="{{ $dato->fecha_fmt }}"
                                data-descripcion="{{ $dato->descripcion }}">
                            <i class="fas fa-list"></i> Detalle
                        </button>
                        {{-- Los despachos de reserva antiguos no guardaron los datos del acta --}}
                        @if($dato->tieneActa())
                            <a href="{{ url('/admin/historial/transferencias/acta/pdf/' . $dato->id) }}" target="_blank" class="btn btn-secondary btn-xs">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                        @endif
                        @if(!$cierre)
                            @if($dato->motivo_bloqueo)
                                <span title="No se puede borrar: {{ $dato->motivo_bloqueo }}">
                                    <button type="button" class="btn btn-secondary btn-xs" style="pointer-events: none" disabled>
                                        <i class="fas fa-trash"></i> Borrar
                                    </button>
                                </span>
                            @else
                                <button type="button" class="btn btn-danger btn-xs" onclick="eliminar({{ $dato->id }}, {{ $dato->es_reserva ? 1 : 0 }})">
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
