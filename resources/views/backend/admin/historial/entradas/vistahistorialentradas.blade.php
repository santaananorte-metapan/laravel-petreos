@extends('adminlte::page')

@section('title', 'Historial / Entradas')

@section('content_header')
    <h1>Historial / Entradas</h1>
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
        .tabla-azul .celda-proyecto { min-width: 260px; font-weight: 600; font-size: 13px; }
        .tabla-azul .celda-descripcion { min-width: 160px; overflow-wrap: anywhere; }
        .tabla-azul .celda-material { font-weight: 600; overflow-wrap: anywhere; }

        /* Proyecto cerrado: el detalle es solo de consulta */
        #modalDetalle .solo-lectura .col-acciones { display: none; }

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
                            <div class="col-12 form-group">
                                <label class="field-label" for="filtro-proyecto">Proyecto</label>
                                <select class="form-control" id="filtro-proyecto" style="width: 100%">
                                    <option value="">— Todos —</option>
                                    @foreach($arrayProyectos as $p)
                                        <option value="{{ $p->id }}" data-cerrado="{{ $p->transferido ? '1' : '0' }}">{{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group mb-md-0">
                                <label class="field-label" for="filtro-fecha-desde">Fecha desde</label>
                                <input type="date" class="form-control" id="filtro-fecha-desde">
                            </div>
                            <div class="col-md-3 form-group mb-md-0">
                                <label class="field-label" for="filtro-fecha-hasta">Fecha hasta</label>
                                <input type="date" class="form-control" id="filtro-fecha-hasta">
                            </div>
                            <div class="col-md-6 text-right">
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
                        <h3><i class="fas fa-list mr-2"></i>Listado de entradas</h3>
                    </div>
                    <div class="card-body" id="tablaDatatable"></div>
                </div>
            </div>
        </section>
    </div>

    {{-- ══ Modal: detalle de la entrada ══ --}}
    <div class="modal fade" id="modalDetalle" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-list mr-2"></i>Detalle de Entrada <span id="detalle-numero"></span></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="font-weight-bold mb-1" id="detalle-proyecto"></p>
                    <p class="text-muted">
                        <i class="fas fa-calendar-alt mr-1"></i><span id="detalle-fecha"></span>
                        <span id="detalle-badge-cerrado" class="badge badge-danger ml-2">Proyecto cerrado: solo consulta</span>
                    </p>
                    <div id="detalle-aviso" class="text-center text-muted py-4"></div>
                    <div id="detalle-contenido" class="table-responsive">
                        <table class="table table-bordered table-sm tabla-azul mb-0">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Material</th>
                                <th>Marca</th>
                                <th>Detalle</th>
                                <th>U/M</th>
                                <th class="text-right">Cantidad</th>
                                <th class="text-right">Precio Unit.</th>
                                <th class="text-right">Total</th>
                                <th class="text-center col-acciones">Opciones</th>
                            </tr>
                            </thead>
                            <tbody id="detalle-tbody"></tbody>
                            <tfoot>
                            <tr>
                                <td colspan="7" class="text-right">TOTAL GENERAL</td>
                                <td class="text-right text-success" id="detalle-total"></td>
                                <td class="col-acciones"></td>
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

    {{-- ══ Modal: editar entrada ══ --}}
    <div class="modal fade" id="modalEditar" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-edit mr-2"></i>Editar Entrada</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="formulario-editar" onsubmit="event.preventDefault(); editar();">
                    <div class="modal-body">
                        <input type="hidden" id="id-editar">
                        <div class="form-group">
                            <label class="field-label" for="fecha-editar">Fecha <span class="text-danger">*</span></label>
                            <input type="date" id="fecha-editar" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="field-label" for="factura-editar">Factura <small>(Opcional)</small></label>
                            <input type="text" id="factura-editar" class="form-control" autocomplete="off" maxlength="100" placeholder="No. de factura">
                        </div>
                        <div class="form-group mb-0">
                            <label class="field-label" for="descripcion-editar">Descripción <small>(Opcional)</small></label>
                            <textarea id="descripcion-editar" class="form-control" rows="3" maxlength="800"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══ Modal: editar material del detalle ══ --}}
    <div class="modal fade" id="modalEditarDetalle" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-edit mr-2"></i>Editar Material</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="formulario-editar-detalle" onsubmit="event.preventDefault(); editarDetalle();">
                    <div class="modal-body">
                        <input type="hidden" id="detalle-id-editar">
                        <p class="font-weight-bold" id="detalle-material-editar"></p>
                        <div class="form-group">
                            <label class="field-label" for="detalle-codigo-editar">Detalle <small>(Opcional)</small></label>
                            <input type="text" id="detalle-codigo-editar" class="form-control" autocomplete="off" maxlength="100">
                        </div>
                        <div class="form-group mb-0">
                            <label class="field-label" for="detalle-precio-editar">Precio unitario <span class="text-danger">*</span> <small>(máx. 4 decimales)</small></label>
                            <input type="number" id="detalle-precio-editar" class="form-control" step="any" min="0" placeholder="0.00">
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-success" formnovalidate><i class="fas fa-save mr-1"></i> Guardar</button>
                    </div>
                </form>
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
        var RUTA_TABLA = "{{ url('/admin/historial/entradas/tabla') }}";
        var AVISO_INICIAL = '<div class="text-center text-muted py-5"><i class="fas fa-filter fa-2x mb-2 d-block"></i>' +
            'Elija un proyecto o un rango de fechas y presione <strong>Filtrar</strong>.<br>Sin filtros se muestra todo el historial.</div>';

        var filtros = {};           // los filtros con que se cargó el listado
        var numeroCarga = 0;
        var entradaActual = null;   // entrada abierta en el detalle: { id, cerrado }
        var materiales = [];        // sus materiales
        var numeroDetalle = 0;

        $(function () {
            $('#tablaDatatable').html(AVISO_INICIAL);

            function conEstado(data) {
                if (!data.id) return data.text;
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

            // Al cerrar una ventana que estaba sobre otra, la de abajo debe seguir desplazándose
            $('.modal').on('hidden.bs.modal', function () {
                if ($('.modal.show').length) $('body').addClass('modal-open');
            });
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

            filtros = { proyecto: $('#filtro-proyecto').val() || '', fecha_desde: desde, fecha_hasta: hasta };
            cargarTabla();
        }

        function limpiarFiltros() {
            numeroCarga++;
            $('#filtro-proyecto').val('').trigger('change');
            $('#filtro-fecha-desde, #filtro-fecha-hasta').val('');
            $('#tablaDatatable').html(AVISO_INICIAL);
        }

        // Después de un cambio: mismos filtros, búsqueda, orden y página
        function recargar() {
            if (!$.fn.DataTable.isDataTable('#tabla')) { cargarTabla(); return; }
            var t = $('#tabla').DataTable();
            cargarTabla({ busqueda: t.search(), pagina: t.page(), largo: t.page.len(), orden: t.order() });
        }

        function cargarTabla(previo) {
            var numero = ++numeroCarga;
            $('#tablaDatatable').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando entradas…</div>');

            $.get(RUTA_TABLA, filtros)
                .done(function (html) {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html(html);
                    if ($('#tabla').length) iniciarTabla(previo);
                })
                .fail(function () {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudo cargar el listado. Presione Filtrar de nuevo.</div>');
                    toastr.error('Error al cargar las entradas');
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

        // ── Editar entrada ────────────────────────────────────────
        function modalEditar(id) {
            openLoading();
            axios.post(urlAdmin + '/admin/historial/entradas/informacion', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success !== 1) { toastr.error('No se pudo cargar la información'); return; }
                    var e = response.data.entrada;
                    $('#id-editar').val(e.id);
                    $('#fecha-editar').val((e.fecha || '').substring(0, 10));
                    $('#factura-editar').val(e.factura || '');
                    $('#descripcion-editar').val(e.descripcion || '');
                    $('#modalEditar').modal('show');
                })
                .catch(function () { closeLoading(); toastr.error('Error al obtener información'); });
        }

        function editar() {
            if (!$('#fecha-editar').val()) { toastr.error('Fecha es requerida'); return; }

            openLoading();
            axios.post(urlAdmin + '/admin/historial/entradas/editar', {
                id: $('#id-editar').val(),
                fecha: $('#fecha-editar').val(),
                factura: $('#factura-editar').val().trim(),
                descripcion: $('#descripcion-editar').val().trim()
            })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success !== 1) { toastr.error(response.data.msg || 'Error al actualizar'); return; }
                    toastr.success('Entrada actualizada correctamente');
                    $('#modalEditar').modal('hide');
                    recargar();
                })
                .catch(function () { closeLoading(); toastr.error('Error al actualizar'); });
        }

        // ── Eliminar (entrada completa o un material) ─────────────
        function confirmarBorrado(titulo, html, accion) {
            Swal.fire({
                title: titulo,
                html: html,
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, eliminar'
            }).then(function (result) { if (result.value) accion(); });
        }

        // El servidor explica en "msg" por qué no se puede eliminar
        function avisoNoEliminado(data) {
            if (data.success === 0) toastr.error('El registro no existe o ya fue eliminado');
            else if (data.success === 99 || !data.msg) toastr.error('Error al eliminar');
            else Swal.fire({ title: 'No se puede eliminar', text: data.msg, type: 'warning', confirmButtonColor: '#2156af', confirmButtonText: 'Entendido' });
        }

        function eliminar(id) {
            confirmarBorrado('¿Eliminar entrada #' + id + '?',
                'Se eliminarán también todos sus materiales. Esta acción no se puede deshacer.',
                function () {
                    openLoading();
                    axios.post(urlAdmin + '/admin/historial/entradas/eliminar', { id: id })
                        .then(function (response) {
                            closeLoading();
                            if (response.data.success === 1) toastr.success('Entrada eliminada correctamente');
                            else avisoNoEliminado(response.data);
                            if (response.data.success <= 1) recargar();
                        })
                        .catch(function () { closeLoading(); toastr.error('Error al eliminar'); });
                });
        }

        // ── Detalle ───────────────────────────────────────────────
        function verDetalle(boton) {
            var d = boton.dataset;
            entradaActual = { id: d.id, cerrado: d.cerrado === '1' };

            $('#detalle-numero').text('#' + d.id);
            $('#detalle-proyecto').text(d.proyecto);
            $('#detalle-fecha').text(d.fecha);
            $('#detalle-badge-cerrado').toggle(entradaActual.cerrado);
            $('#detalle-contenido').toggleClass('solo-lectura', entradaActual.cerrado);

            $('#modalDetalle').modal('show');
            cargarDetalle();
        }

        function cargarDetalle() {
            var numero = ++numeroDetalle;
            $('#detalle-contenido').hide();
            $('#detalle-aviso').html('<i class="fas fa-spinner fa-spin fa-2x"></i>').show();

            axios.post(urlAdmin + '/admin/historial/entradas/detalle', { id: entradaActual.id })
                .then(function (response) {
                    if (numero !== numeroDetalle) return; // ya se abrió otra entrada
                    materiales = response.data.detalle || [];
                    pintarDetalle();
                })
                .catch(function () {
                    if (numero !== numeroDetalle) return;
                    $('#detalle-aviso').text('No se pudo cargar el detalle.');
                    toastr.error('Error al cargar el detalle');
                });
        }

        function pintarDetalle() {
            if (!materiales.length) { $('#detalle-aviso').text('Esta entrada no tiene materiales registrados.'); return; }

            var totalGeneral = 0;
            $('#detalle-tbody').html(materiales.map(function (m, i) {
                var total = Number(m.precio_raw) * Number(m.cantidad_inicial);
                totalGeneral += total;

                return '<tr>' +
                    '<td class="text-muted">' + (i + 1) + '</td>' +
                    '<td class="celda-material">' + escapar(m.material) + '</td>' +
                    '<td>' + escapar(m.marca) + '</td>' +
                    '<td>' + escapar(m.codigo) + '</td>' +
                    '<td>' + escapar(m.unidad_medida) + '</td>' +
                    '<td class="text-right">' + Number(m.cantidad_inicial).toLocaleString('en-US') + '</td>' +
                    '<td class="text-right">' + dinero(Number(m.precio_raw), 4) + '</td>' +
                    '<td class="text-right font-weight-bold">' + dinero(total) + '</td>' +
                    '<td class="text-center text-nowrap col-acciones">' +
                    '<button type="button" class="btn btn-primary btn-xs mr-1" onclick="modalEditarDetalle(' + i + ')"><i class="fas fa-edit"></i> Editar</button>' +
                    '<button type="button" class="btn btn-danger btn-xs" onclick="eliminarDetalle(' + i + ')"><i class="fas fa-trash"></i> Borrar</button>' +
                    '</td></tr>';
            }).join(''));

            $('#detalle-total').text(dinero(totalGeneral));
            $('#detalle-aviso').hide();
            $('#detalle-contenido').show();
        }

        function modalEditarDetalle(indice) {
            var m = materiales[indice];
            $('#detalle-id-editar').val(m.id);
            $('#detalle-material-editar').text(m.material);
            $('#detalle-codigo-editar').val(m.codigo);
            $('#detalle-precio-editar').val(Number(m.precio_raw));
            $('#modalEditarDetalle').modal('show');
        }

        function editarDetalle() {
            var precio = $('#detalle-precio-editar').val().trim();
            // La base guarda hasta 6 enteros y 4 decimales
            if (precio === '' || !/^(\d{1,6}(\.\d{0,4})?|\.\d{1,4})$/.test(precio)) {
                toastr.error('Precio debe ser positivo, menor que 1 millón y de máximo 4 decimales');
                return;
            }

            openLoading();
            axios.post(urlAdmin + '/admin/historial/entradas/detalle/editar', {
                id: $('#detalle-id-editar').val(),
                codigo: $('#detalle-codigo-editar').val().trim(),
                precio: precio
            })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success !== 1) { toastr.error(response.data.msg || 'Error al actualizar'); return; }
                    toastr.success('Actualizado correctamente');
                    $('#modalEditarDetalle').modal('hide');
                    cargarDetalle();
                    recargar(); // cambia el total de la entrada
                })
                .catch(function () { closeLoading(); toastr.error('Error al actualizar'); });
        }

        function eliminarDetalle(indice) {
            var m = materiales[indice];
            confirmarBorrado('¿Eliminar material?',
                '<b>' + escapar(m.material) + '</b>' +
                (materiales.length === 1 ? '<br><br>Es el único material de esta entrada, así que la entrada completa también se eliminará.' : ''),
                function () {
                    openLoading();
                    axios.post(urlAdmin + '/admin/historial/entradas/detalle/eliminar', { id: m.id })
                        .then(function (response) {
                            closeLoading();
                            if (response.data.success !== 1) { avisoNoEliminado(response.data); return; }

                            if (response.data.entrada_borrada) {
                                toastr.success('Material eliminado. La entrada se eliminó por no tener más materiales.');
                                $('#modalDetalle').modal('hide');
                            } else {
                                toastr.success('Material eliminado correctamente');
                                cargarDetalle();
                            }
                            recargar();
                        })
                        .catch(function () { closeLoading(); toastr.error('Error al eliminar'); });
                });
        }
    </script>
@endsection
