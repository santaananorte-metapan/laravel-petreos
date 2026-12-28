@extends('adminlte::page')

@section('title', 'Historial / Transferencias')

@section('content_header')
    <h1>Historial / Transferencias</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('content')

    <style>
        .seccion-header {
            background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%);
            border-radius: 10px 10px 0 0;
            padding: 12px 18px;
        }
        .seccion-header h3 {
            color: #fff; font-size: 14px; font-weight: 700;
            letter-spacing: .05em; text-transform: uppercase; margin: 0;
        }
        .card-info {
            border: none; border-radius: 10px;
            box-shadow: 0 2px 18px rgba(33,86,175,.13); margin-bottom: 20px;
        }
        .field-label {
            font-size: 11px; font-weight: 700; color: #6b7a99;
            text-transform: uppercase; letter-spacing: .06em;
            margin-bottom: 5px; display: block;
        }
        .field-label small { text-transform: none; font-weight: 400; }

        .tabla-azul { min-width: 1000px; }
        .tabla-azul thead th {
            background: #2f6bc9; color: #fff; font-size: 11px; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase;
            border-color: #2f6bc9; padding: 10px 12px; white-space: nowrap;
        }
        .tabla-azul tbody td { vertical-align: middle; font-size: 14px; padding: 9px 12px; }
        .tabla-azul tfoot td { background: #f4f7fc; font-weight: 700; padding: 10px 12px; }
        .tabla-azul .celda-proyecto { min-width: 220px; font-weight: 600; font-size: 13px; }
        .tabla-azul .celda-descripcion { min-width: 160px; overflow-wrap: anywhere; }
        .tabla-azul .celda-material { font-weight: 600; overflow-wrap: anywhere; }

        .modal-azul { background: #2156af; }
        .modal-azul .modal-title, .modal-azul .close { color: #fff; }
    </style>

    <div id="divcontenedor">

        {{-- ══ Filtros ══ --}}
        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-filter mr-2"></i>Filtros</h3>
                    </div>
                    <div class="card-body">
                        <form class="row align-items-end" onsubmit="event.preventDefault(); filtrar();">
                            <div class="col-md-8 form-group">
                                <label class="field-label" for="filtro-proyecto">Proyecto</label>
                                <select class="form-control" id="filtro-proyecto" style="width: 100%">
                                    <option value="">— Todos —</option>
                                    <option value="general">Salida General</option>
                                    @foreach($arrayProyectos as $p)
                                        <option value="{{ $p->id }}" data-cerrado="{{ $p->transferido ? '1' : '0' }}">{{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="field-label" for="filtro-tipo-busqueda">Buscar el proyecto como</label>
                                <select class="form-control" id="filtro-tipo-busqueda">
                                    <option value="origen">Origen del material</option>
                                    <option value="destino">Destino del material</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label class="field-label" for="filtro-material">Material</label>
                                <input type="text" class="form-control" id="filtro-material" autocomplete="off" placeholder="Ej: clavo">
                            </div>
                            <div class="col-md-2 form-group mb-md-0">
                                <label class="field-label" for="filtro-fecha-desde">Fecha desde</label>
                                <input type="date" class="form-control" id="filtro-fecha-desde">
                            </div>
                            <div class="col-md-2 form-group mb-md-0">
                                <label class="field-label" for="filtro-fecha-hasta">Fecha hasta</label>
                                <input type="date" class="form-control" id="filtro-fecha-hasta">
                            </div>
                            <div class="col-md-4 text-right">
                                <button type="button" class="btn btn-outline-secondary mr-2" onclick="limpiarFiltros()">
                                    <i class="fas fa-times mr-1"></i> Limpiar
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search mr-1"></i> Filtrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ Listado ══ --}}
        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-list mr-2"></i>Listado de transferencias</h3>
                    </div>
                    <div class="card-body" id="tablaDatatable"></div>
                </div>
            </div>
        </section>
    </div>

    {{-- ══ Modal: detalle de la transferencia ══ --}}
    <div class="modal fade" id="modalDetalle" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-list mr-2"></i>Detalle de Transferencia <span id="detalle-numero"></span></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1"><span class="field-label d-inline mr-1">Origen</span> <b id="detalle-origen"></b></p>
                    <p class="mb-1" id="detalle-fila-destino"><span class="field-label d-inline mr-1">Destino</span> <b id="detalle-destino"></b></p>
                    <p class="text-muted">
                        <i class="fas fa-calendar-alt mr-1"></i><span id="detalle-fecha"></span>
                        <span id="detalle-descripcion" class="ml-3"></span>
                    </p>
                    <div id="detalle-aviso" class="text-center text-muted py-4"></div>
                    <div id="detalle-contenido" class="table-responsive">
                        <table class="table table-bordered table-sm tabla-azul mb-0">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Material</th>
                                <th>Objeto específico</th>
                                <th>U/M</th>
                                <th class="text-right">Cantidad</th>
                                <th class="text-right">Precio Unit.</th>
                                <th class="text-right">Total</th>
                            </tr>
                            </thead>
                            <tbody id="detalle-tbody"></tbody>
                            <tfoot>
                            <tr>
                                <td colspan="6" class="text-right">TOTAL</td>
                                <td class="text-right text-success" id="detalle-total"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ Modal: qué significa cada tipo ══ --}}
    <div class="modal fade" id="modalAyudaTipo" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-question-circle mr-2"></i>¿Qué significa cada tipo?</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p><span class="badge badge-info">Reserva a proyecto</span> El material estaba apartado y se despachó a otro proyecto desde Reservas pendientes. Si se borra, la reserva vuelve a pendientes.</p>
                    <p><span class="badge badge-success">Transferencia directa</span> Pasó de un proyecto cerrado a otro proyecto desde Transferencia Materiales, sin apartarlo antes.</p>
                    <p><span class="badge badge-warning">Salida general</span> Se usó para mantenimiento de instalaciones, no en un proyecto. Si venía de una reserva, dice <b>Reserva a salida general</b>.</p>
                    <p class="mb-0"><span class="badge badge-secondary">Cierre de proyecto</span> No es un traslado: es el registro del material que sobró al cerrar el proyecto.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    {{-- Esta página usa SweetAlert2 v8: el ícono se indica con "type" --}}
    <script>
        var RUTA_TABLA = "{{ url('/admin/historial/transferencias/tabla') }}";

        var filtros = {};       // los filtros con que se cargó el listado
        var numeroCarga = 0;
        var numeroDetalle = 0;

        $(function () {
            function conEstado(data) {
                if (!data.id || data.id === 'general') return data.text;
                var cerrado = $(data.element).data('cerrado') == 1;
                return $('<span>').text(data.text + ' ')
                    .append($('<span>').addClass('badge ' + (cerrado ? 'badge-danger' : 'badge-success')).text(cerrado ? 'Cerrado' : 'En ejecución'));
            }

            $('#filtro-proyecto').select2({
                theme: 'bootstrap-5',
                placeholder: '— Todos —',
                allowClear: true,
                language: { noResults: function () { return 'Búsqueda no encontrada'; } },
                templateResult: conEstado,
                templateSelection: conEstado
            });

            cargarTabla();
        });

        function escapar(texto) {
            return $('<div>').text(texto == null ? '' : texto).html();
        }

        function dinero(valor, maximo) {
            return '$' + valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: maximo || 2 });
        }

        // ── Listado ───────────────────────────────────────────────
        function filtrar() {
            var desde = $('#filtro-fecha-desde').val(), hasta = $('#filtro-fecha-hasta').val();
            if (desde && hasta && desde > hasta) { toastr.error('La fecha desde no puede ser mayor que la fecha hasta'); return; }

            filtros = { proyecto: $('#filtro-proyecto').val() || '', tipo_busqueda: $('#filtro-tipo-busqueda').val(), material: $('#filtro-material').val().trim(), fecha_desde: desde, fecha_hasta: hasta };
            cargarTabla();
        }

        function limpiarFiltros() {
            $('#filtro-proyecto').val('').trigger('change');
            $('#filtro-tipo-busqueda').val('origen');
            $('#filtro-material, #filtro-fecha-desde, #filtro-fecha-hasta').val('');
            filtrar();
        }

        // Después de un cambio: mismos filtros, búsqueda, orden y página
        function recargar() {
            if (!$.fn.DataTable.isDataTable('#tabla')) { cargarTabla(); return; }
            var t = $('#tabla').DataTable();
            cargarTabla({ busqueda: t.search(), pagina: t.page(), largo: t.page.len(), orden: t.order() });
        }

        function cargarTabla(previo) {
            var numero = ++numeroCarga;
            $('#tablaDatatable').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando transferencias…</div>');

            $.get(RUTA_TABLA, filtros)
                .done(function (html) {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html(html);
                    if ($('#tabla').length) iniciarTabla(previo);
                })
                .fail(function () {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudo cargar el listado. Presione Filtrar de nuevo.</div>');
                    toastr.error('Error al cargar las transferencias');
                });
        }

        function iniciarTabla(previo) {
            var tabla = $('#tabla').DataTable({
                order: previo ? previo.orden : [[0, 'desc']], // fecha, lo más reciente primero
                columnDefs: [{ targets: -1, orderable: false, searchable: false }],
                autoWidth: false,
                responsive: false,
                pageLength: previo ? previo.largo : 50,
                pagingType: 'full_numbers',
                lengthMenu: [[50, 100, -1], [50, 100, 'Todo']],
                language: {
                    sLengthMenu: 'Mostrar _MENU_ registros',
                    sZeroRecords: 'No se encontraron resultados',
                    sInfo: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    sInfoEmpty: 'Mostrando 0 a 0 de 0 registros',
                    sInfoFiltered: '(filtrado de _MAX_ registros)',
                    sSearch: 'Buscar:',
                    oPaginate: { sFirst: 'Primero', sLast: 'Último', sNext: 'Siguiente', sPrevious: 'Anterior' }
                },
                dom:
                    "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                    "tr" +
                    "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });

            if (previo) {
                tabla.search(previo.busqueda).draw();
                tabla.page(Math.min(previo.pagina, Math.max(tabla.page.info().pages - 1, 0))).draw('page');
            }
        }

        // ── Eliminar ──────────────────────────────────────────────
        function eliminar(id, esReserva) {
            Swal.fire({
                title: '¿Eliminar transferencia #' + id + '?',
                html: 'El material regresa al proyecto de origen. Esta acción no se puede deshacer.' +
                    (esReserva ? '<br><br>Como viene de una reserva, esta vuelve a <b>Reservas pendientes</b>.' : ''),
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, eliminar'
            }).then(function (result) {
                if (!result.value) return;
                openLoading();
                axios.post(urlAdmin + '/admin/historial/transferencias/eliminar', { id: id })
                    .then(function (response) {
                        closeLoading();
                        var d = response.data;
                        if (d.success === 1) {
                            toastr.success(d.reservas ? 'Transferencia eliminada. La reserva volvió a pendientes.' : 'Transferencia eliminada correctamente');
                        } else if (d.success === 2) {
                            Swal.fire({ title: 'No se puede eliminar', text: d.mensaje, type: 'warning', confirmButtonColor: '#2156af', confirmButtonText: 'Entendido' });
                        } else {
                            toastr.error(d.success === 0 ? 'La transferencia no existe o ya fue eliminada' : 'Error al eliminar');
                        }
                        if (d.success !== 99) recargar();
                    })
                    .catch(function () { closeLoading(); toastr.error('Error al eliminar'); });
            });
        }

        // ── Detalle ───────────────────────────────────────────────
        function verDetalle(boton) {
            var d = boton.dataset;
            var numero = ++numeroDetalle;

            $('#detalle-numero').text('#' + d.id);
            $('#detalle-origen').text(d.origen);
            $('#detalle-destino').text(d.destino);
            $('#detalle-fila-destino').toggle(d.destino !== '');
            $('#detalle-fecha').text(d.fecha);
            $('#detalle-descripcion').text(d.descripcion);
            $('#detalle-contenido').hide();
            $('#detalle-aviso').html('<i class="fas fa-spinner fa-spin fa-2x"></i>').show();
            $('#modalDetalle').modal('show');

            axios.post(urlAdmin + '/admin/historial/transferencias/detalle', { id: d.id })
                .then(function (response) {
                    if (numero === numeroDetalle) pintarDetalle(response.data.detalle || []); // si no, ya se abrió otra
                })
                .catch(function () {
                    if (numero !== numeroDetalle) return;
                    $('#detalle-aviso').text('No se pudo cargar el detalle.');
                    toastr.error('Error al cargar el detalle');
                });
        }

        function pintarDetalle(materiales) {
            if (!materiales.length) { $('#detalle-aviso').text('Esta transferencia no tiene materiales registrados.'); return; }

            var totalGeneral = 0;
            $('#detalle-tbody').html(materiales.map(function (m, i) {
                var total = m.precio * m.cantidad_sobrante;
                totalGeneral += total;

                return '<tr>' +
                    '<td class="text-muted">' + (i + 1) + '</td>' +
                    '<td class="celda-material">' + escapar(m.nombre_material) + '</td>' +
                    '<td><small>' + escapar(m.objeto_especifico) + '</small></td>' +
                    '<td>' + escapar(m.unidad_medida) + '</td>' +
                    '<td class="text-right">' + Number(m.cantidad_sobrante).toLocaleString('en-US') + '</td>' +
                    '<td class="text-right">' + dinero(m.precio, 4) + '</td>' +
                    '<td class="text-right font-weight-bold">' + dinero(total) + '</td></tr>';
            }).join(''));

            $('#detalle-total').text(dinero(totalGeneral));
            $('#detalle-aviso').hide();
            $('#detalle-contenido').show();
        }
    </script>
@endsection
