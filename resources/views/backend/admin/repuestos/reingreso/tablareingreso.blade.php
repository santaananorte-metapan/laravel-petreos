@if($lista->isEmpty())
    <div class="text-center text-muted py-5" data-vacio>
        <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
        Este proyecto no tiene salidas de material, así que no hay nada que reingresar.
    </div>
@else
    <div class="table-responsive">
        <table id="tabla" class="table table-bordered" style="width:100%">
            <thead>
            <tr>
                <th>Fecha salida</th>
                <th>Salida #</th>
                <th>Material</th>
                <th>U/M</th>
                <th class="text-right">Salió</th>
                <th class="text-right">Reingresado</th>
                <th class="text-right">Pendiente</th>
                <th>Descripción</th>
                <th class="text-center">Acción</th>
            </tr>
            </thead>
            <tbody>
            @foreach($lista as $fila)
                <tr>
                    <td class="text-nowrap" data-order="{{ $fila->fecha_iso }}">{{ $fila->fecha }}</td>
                    <td>{{ $fila->id_salida }}</td>
                    <td class="celda-material">{{ $fila->material }}</td>
                    <td>{{ $fila->medida }}</td>
                    <td class="text-right" data-order="{{ $fila->cantidad_salida }}">{{ number_format($fila->cantidad_salida) }}</td>
                    <td class="text-right" data-order="{{ $fila->reingresado }}">{{ number_format($fila->reingresado) }}</td>
                    <td class="text-right font-weight-bold" data-order="{{ $fila->pendiente }}">{{ number_format($fila->pendiente) }}</td>
                    <td>{{ $fila->descripcion }}</td>
                    <td class="text-center text-nowrap">
                        @if($fila->pendiente > 0)
                            <button type="button" class="btn btn-primary btn-xs" onclick="modalReingreso(this)"
                                    data-id="{{ $fila->id }}"
                                    data-salida="{{ $fila->id_salida }}"
                                    data-fecha="{{ $fila->fecha }}"
                                    data-fecha-iso="{{ $fila->fecha_iso }}"
                                    data-pendiente="{{ $fila->pendiente }}"
                                    data-medida="{{ $fila->medida }}"
                                    data-material="{{ $fila->material }}">
                                <i class="fas fa-undo"></i> Reingresar
                            </button>
                        @else
                            <span class="badge badge-success">Completo</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
