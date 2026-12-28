@extends('adminlte::page')

@section('title', 'Historial de Reingresos')

@section('content_header')
    <h1>Historial de Reingresos</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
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
        .tabla-azul .celda-proyecto { min-width: 200px; font-weight: 600; font-size: 13px; }
        .tabla-azul .celda-descripcion { min-width: 160px; overflow-wrap: anywhere; }
        .tabla-azul .celda-material { min-width: 140px; font-weight: 600; overflow-wrap: anywhere; }

        .resumen { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .resumen > div { flex: 1 1 180px; background: #f4f7fc; border-left: 4px solid #2156af; border-radius: 6px; padding: 10px 14px; }
        .resumen b { font-size: 20px; }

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
                            <div class="col-md-7 form-group">
                                <label class="field-label" for="filtro-proyecto">Proyecto</label>
                                <select class="form-control" id="filtro-proyecto" style="width: 100%">
                                    <option value="">— Todos —</option>
                                    @foreach($arrayProyectos as $p)
                                        <option value="{{ $p->id }}" data-cerrado="{{ $p->transferido ? '1' : '0' }}">{{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5 form-group">
                                <label class="field-label" for="filtro-material">Material</label>
                                <input type="text" class="form-control" id="filtro-material" autocomplete="off" placeholder="Ej: cemento">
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
                        <h3><i class="fas fa-list mr-2"></i>Reingresos registrados</h3>
                    </div>
                    <div class="card-body" id="tablaDatatable"></div>
                </div>
            </div>
        </section>
    </div>

    {{-- ══ Modal: editar reingreso ══ --}}
    <div class="modal fade" id="modalEditar" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-edit mr-2"></i>Editar Reingreso</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="formulario-editar" onsubmit="event.preventDefault(); editar();">
                    <div class="modal-body">
                        <input type="hidden" id="id-editar">
                        <p class="font-weight-bold mb-1" id="material-editar"></p>
                        <p class="mb-1">Cantidad reingresada: <b id="cantidad-editar"></b></p>
                        <p class="text-muted small">La cantidad no se puede cambiar. Si está mal, borre el reingreso y regístrelo de nuevo.</p>
                        <div class="form-group">
                            <label class="field-label" for="fecha-editar">Fecha de reingreso <span class="text-danger">*</span> <small>(salida: <span id="fecha-salida-editar"></span>)</small></label>
                            <input type="date" id="fecha-editar" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="field-label" for="justificacion-editar">Justificación <span class="text-danger">*</span></label>
                            <textarea id="justificacion-editar" class="form-control" rows="3" maxlength="1000"></textarea>
                        </div>
                        <div class="form-group mb-0">
                            <label class="field-label" for="archivo-editar">Documento de respaldo <small>(PDF, JPG o PNG, máx. 5 MB)</small></label>
                            <div id="archivo-actual" class="mb-2">
                                <a id="archivo-link" href="#" target="_blank" rel="noopener" class="btn btn-info btn-xs mr-2"><i class="fas fa-eye"></i> Ver el actual</a>
                                <label class="mb-0 font-weight-normal"><input type="checkbox" id="quitar-archivo"> Quitarlo</label>
                            </div>
                            <input type="file" class="form-control-file" id="archivo-editar" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted" id="archivo-nota">Si sube uno nuevo, reemplaza al actual.</small>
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
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    {{-- Esta página usa SweetAlert2 v8: el ícono se indica con "type" --}}
    <script>
        var RUTA_TABLA = "{{ url('/admin/historial/reingreso/tabla') }}";
        var AVISO_INICIAL = '<div class="text-center text-muted py-5"><i class="fas fa-filter fa-2x mb-2 d-block"></i>' +
            'Elija un proyecto, un material o un rango de fechas y presione <strong>Filtrar</strong>.<br>Sin filtros se muestra todo el historial.</div>';

        var filtros = {};           // los filtros con que se cargó el listado
        var numeroCarga = 0;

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

        });

        function escapar(texto) {
            return $('<div>').text(texto == null ? '' : texto).html();
        }

        // ── Listado ───────────────────────────────────────────────
        function filtrar() {
            var desde = $('#filtro-fecha-desde').val(), hasta = $('#filtro-fecha-hasta').val();
            if (desde && hasta && desde > hasta) { toastr.error('La fecha desde no puede ser mayor que la fecha hasta'); return; }

            filtros = { proyecto: $('#filtro-proyecto').val() || '', material: $('#filtro-material').val().trim(), fecha_desde: desde, fecha_hasta: hasta };
            cargarTabla();
        }

        function limpiarFiltros() {
            numeroCarga++;
            $('#filtro-proyecto').val('').trigger('change');
            $('#filtro-material, #filtro-fecha-desde, #filtro-fecha-hasta').val('');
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
            $('#tablaDatatable').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando reingresos…</div>');

            $.get(RUTA_TABLA, filtros)
                .done(function (html) {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html(html);
                    if ($('#tabla').length) iniciarTabla(previo);
                })
                .fail(function () {
                    if (numero !== numeroCarga) return;
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudo cargar el listado. Presione Filtrar de nuevo.</div>');
                    toastr.error('Error al cargar los reingresos');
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

        function avisar(titulo, texto) {
            Swal.fire({ title: titulo, text: texto, type: 'warning', confirmButtonColor: '#2156af', confirmButtonText: 'Entendido' });
        }

        // ── Editar ────────────────────────────────────────────────
        function modalEditar(id) {
            openLoading();
            axios.post(urlAdmin + '/admin/historial/reingreso/informacion', { id: id })
                .then(function (response) {
                    closeLoading();
                    var d = response.data;
                    if (d.success === 3) { avisar('No se puede editar', d.mensaje); recargar(); return; }
                    if (d.success !== 1) { toastr.error('El reingreso no existe o ya fue eliminado'); recargar(); return; }

                    var r = d.reingreso;
                    document.getElementById('formulario-editar').reset();
                    $('#id-editar').val(r.id);
                    $('#material-editar').text(r.material);
                    $('#cantidad-editar').text(r.cantidad);
                    $('#fecha-editar').val((r.fecha || '').substring(0, 10));
                    $('#fecha-salida-editar').text((r.fecha_salida || '').substring(0, 10).split('-').reverse().join('/'));
                    $('#justificacion-editar').val(r.justificacion);
                    $('#archivo-link').attr('href', r.archivo_url || '#');
                    $('#archivo-actual, #archivo-nota').toggle(!!r.archivo_url);
                    $('#modalEditar').modal('show');
                })
                .catch(function () { closeLoading(); toastr.error('Error al obtener información'); });
        }

        function editar() {
            var justificacion = $('#justificacion-editar').val().trim();
            var archivo = document.getElementById('archivo-editar').files[0];

            if (!$('#fecha-editar').val()) { toastr.error('Fecha es requerida'); return; }
            if (justificacion.length < 5) { toastr.error('Justificación debe tener al menos 5 caracteres'); return; }
            if (archivo && ['application/pdf', 'image/jpeg', 'image/png'].indexOf(archivo.type) === -1) { toastr.error('El documento debe ser PDF, JPG o PNG'); return; }
            if (archivo && archivo.size > 5 * 1024 * 1024) { toastr.error('El documento no puede pesar más de 5 MB'); return; }

            var datos = new FormData();
            datos.append('id', $('#id-editar').val());
            datos.append('fecha', $('#fecha-editar').val());
            datos.append('justificacion', justificacion);
            datos.append('quitar_archivo', $('#quitar-archivo').is(':checked') ? 1 : 0);
            if (archivo) datos.append('archivo', archivo);

            openLoading();
            axios.post(urlAdmin + '/admin/historial/reingreso/editar', datos)
                .then(function (response) {
                    closeLoading();
                    var d = response.data;
                    if (d.success === 1) {
                        toastr.success('Reingreso actualizado correctamente');
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else if (d.mensaje) {
                        avisar('No se puede guardar', d.mensaje); // la ventana sigue abierta para corregir
                    } else {
                        toastr.error('Error al actualizar');
                    }
                })
                .catch(function () { closeLoading(); toastr.error('Error al actualizar'); });
        }

        // ── Eliminar ──────────────────────────────────────────────
        function eliminar(boton) {
            var d = boton.dataset;
            Swal.fire({
                title: '¿Eliminar reingreso?',
                html: 'Se quitarán de las existencias <b>' + escapar(d.cantidad) + '</b> unidades de<br><b>' + escapar(d.material) + '</b>.<br><br>' +
                    (d.documento === '1' ? 'También se borrará su documento. ' : '') + 'Esta acción no se puede deshacer.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, eliminar'
            }).then(function (result) {
                if (!result.value) return;
                openLoading();
                axios.post(urlAdmin + '/admin/historial/reingreso/eliminar', { id: d.id })
                    .then(function (response) {
                        closeLoading();
                        var r = response.data;
                        if (r.success === 1) toastr.success('Reingreso eliminado correctamente');
                        else if (r.success === 2) avisar('No se puede eliminar', r.mensaje);
                        else toastr.error(r.success === 0 ? 'El reingreso no existe o ya fue eliminado' : 'Error al eliminar');
                        if (r.success !== 99) recargar();
                    })
                    .catch(function () { closeLoading(); toastr.error('Error al eliminar'); });
            });
        }
    </script>
@endsection
