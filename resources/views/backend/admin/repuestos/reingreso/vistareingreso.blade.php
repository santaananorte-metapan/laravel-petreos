@extends('adminlte::page')

@section('title', 'Reingreso de Materiales')

@section('content_header')
    <h1>Reingreso de Materiales</h1>
@stop

{{-- Activa plugins que necesitas --}}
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

        #tabla { min-width: 900px; }
        #tabla thead th {
            background: #2f6bc9; color: #fff; font-size: 11px; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase;
            border-color: #2f6bc9; padding: 10px 12px; white-space: nowrap;
        }
        #tabla thead th:not(.sorting_disabled) { padding-right: 30px; } /* espacio para las flechas de orden */
        #tabla tbody td { vertical-align: middle; font-size: 14px; padding: 9px 12px; }
        #tabla tbody td.celda-material { font-weight: 600; }
    </style>

    <div id="divcontenedor">

        <section class="content">
            <div class="container-fluid">

                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-map-marker-alt mr-2"></i>Proyecto</h3>
                    </div>
                    <div class="card-body">
                        <label class="field-label" for="select-proyecto">Proyecto <span class="text-danger">*</span></label>
                        <select id="select-proyecto" class="form-control" style="width: 100%">
                            <option value="" selected disabled>{{ $proyectos->isEmpty() ? 'No hay proyectos con material por reingresar' : 'Seleccionar Proyecto' }}</option>
                            @foreach($proyectos as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-undo mr-2"></i>Salidas del proyecto</h3>
                    </div>
                    <div class="card-body">
                        <div class="custom-control custom-checkbox mb-3" id="bloque-pendientes" style="display: none">
                            <input type="checkbox" class="custom-control-input" id="solo-pendientes">
                            <label class="custom-control-label font-weight-normal" for="solo-pendientes">Mostrar solo lo pendiente de reingresar</label>
                            <button type="button" class="btn btn-link p-0 ml-1 align-baseline" onclick="ayudaPendientes()"
                                    title="¿Para qué sirve?" aria-label="¿Para qué sirve esta casilla?">
                                <i class="fas fa-question-circle"></i>
                            </button>
                        </div>
                        <div id="tablaDatatable">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-hand-pointer fa-2x mb-2 d-block"></i>
                                Seleccione un proyecto para ver sus salidas.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        {{-- ══ Modal: registrar reingreso ══ --}}
        <div class="modal fade" id="modalReingreso" data-backdrop="static">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header" style="background: #2156af">
                        <h4 class="modal-title" style="color: #fff"><i class="fas fa-undo mr-2"></i>Reingreso de Material</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar" style="color: #fff">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formulario-reingreso" onsubmit="event.preventDefault(); guardarReingreso();">
                        <div class="modal-body">
                            <p class="mb-1"><strong id="material-reingreso"></strong> <span class="text-muted" id="medida-reingreso"></span></p>
                            <p class="text-muted" id="salida-reingreso"></p>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="field-label" for="cantidad-reingreso">Cantidad a reingresar <span class="text-danger">*</span> <small>(máx. <span id="max-reingreso"></span>)</small></label>
                                    <div class="input-group">
                                        <input type="number" min="1" step="1" class="form-control" id="cantidad-reingreso" autocomplete="off" placeholder="0">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" onclick="reingresarTodo()">Todo</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="field-label" for="fecha-reingreso">Fecha de reingreso <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="fecha-reingreso">
                                </div>
                                <div class="col-12 form-group">
                                    <label class="field-label" for="justificacion-reingreso">Justificación <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="justificacion-reingreso" rows="3" maxlength="1000" placeholder="Motivo por el que vuelve el material…"></textarea>
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label class="field-label" for="archivo-reingreso">Documento de respaldo <small>(Opcional: PDF, JPG o PNG, máx. 5 MB)</small></label>
                                    <input type="file" class="form-control-file" id="archivo-reingreso" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-success" formnovalidate><i class="fas fa-save mr-1"></i> Guardar Reingreso</button>
                        </div>
                    </form>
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

    <script>
        var actual = null;      // salida elegida: { id, pendiente, fecha, fechaIso }
        var numeroCarga = 0;

        $(function () {
            $('#select-proyecto').select2({
                theme: 'bootstrap-5',
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            }).on('change', function () { cargarTabla(); });

            $('#solo-pendientes').on('change', filtrarPendientes);
            $('#modalReingreso').on('shown.bs.modal', function () { document.getElementById('cantidad-reingreso').focus(); });
        });

        // ── Tabla de salidas ──────────────────────────────────────
        // "previo" conserva la búsqueda, el orden y la página al recargar después de guardar
        function cargarTabla(previo) {
            var numero = ++numeroCarga;

            openLoading();
            $.get("{{ url('/admin/reingreso/tabla') }}/" + $('#select-proyecto').val())
                .done(function (html) {
                    if (numero !== numeroCarga) return; // ya se eligió otro proyecto
                    closeLoading();
                    $('#tablaDatatable').html(html);
                    $('#bloque-pendientes').toggle($('#tabla').length > 0);
                    if ($('#tabla').length) iniciarTabla(previo);
                })
                .fail(function () {
                    if (numero !== numeroCarga) return;
                    closeLoading();
                    $('#bloque-pendientes').hide();
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudieron cargar las salidas. Elija el proyecto de nuevo.</div>');
                    $('#select-proyecto').val('').trigger('change.select2');
                    toastr.error('Error al cargar los datos');
                });
        }

        function iniciarTabla(previo) {
            var tabla = $('#tabla').DataTable({
                order: [], // al abrir se respeta el orden del servidor: lo más reciente primero
                columnDefs: [{ targets: -1, orderable: false }],
                autoWidth: false,
                responsive: false,
                pagingType: 'full_numbers',
                lengthMenu: [[25, 100, -1], [25, 100, 'Todo']],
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

            if (previo) tabla.page.len(previo.largo).search(previo.busqueda).order(previo.orden);
            filtrarPendientes();
            if (previo) tabla.page(Math.min(previo.pagina, Math.max(tabla.page.info().pages - 1, 0))).draw('page');
        }

        function filtrarPendientes() {
            $('#tabla').DataTable().column(6).search($('#solo-pendientes').prop('checked') ? '^[1-9]' : '', true, false).draw();
        }

        function ayudaPendientes() {
            // Esta página usa SweetAlert2 v8, donde el ícono se indica con "type"
            Swal.fire({
                title: '¿Para qué sirve esta casilla?',
                html: '<div class="text-left">' +
                    '<p>Oculta las salidas que ya se devolvieron completas y deja solo las que todavía se pueden reingresar.</p>' +
                    '<p><b>Ejemplo:</b> si salieron 10 y volvieron 10, esa salida se oculta. Si salieron 20 y volvieron 5, se sigue mostrando con 15 pendientes.</p>' +
                    '<p class="mb-0">Solo cambia lo que se ve en la tabla, no modifica ningún dato. «Pendiente» es lo máximo que se puede reingresar; no significa que el material deba volver.</p>' +
                    '</div>',
                type: 'question',
                confirmButtonColor: '#2156af',
                confirmButtonText: 'Entendido'
            });
        }

        function recargar() {
            var tabla = $('#tabla').DataTable();
            cargarTabla({ busqueda: tabla.search(), pagina: tabla.page(), largo: tabla.page.len(), orden: tabla.order() });
        }

        // ── Registrar reingreso ───────────────────────────────────
        function modalReingreso(boton) {
            var d = boton.dataset;
            document.getElementById('formulario-reingreso').reset();
            actual = { id: d.id, pendiente: Number(d.pendiente), fecha: d.fecha, fechaIso: d.fechaIso };

            $('#material-reingreso').text(d.material);
            $('#medida-reingreso').text(d.medida ? '(' + d.medida + ')' : '');
            $('#salida-reingreso').text('Salida #' + d.salida + ' del ' + d.fecha);
            $('#max-reingreso').text(actual.pendiente.toLocaleString('en-US'));
            $('#cantidad-reingreso').attr('max', actual.pendiente);
            $('#fecha-reingreso').attr('min', actual.fechaIso).attr('max', hoy()).val(hoy());

            $('#modalReingreso').modal('show');
        }

        function hoy() {
            var f = new Date();
            return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
        }

        function reingresarTodo() {
            $('#cantidad-reingreso').val(actual.pendiente);
        }

        function guardarReingreso() {
            var cantidad      = $('#cantidad-reingreso').val();
            var fecha         = $('#fecha-reingreso').val();
            var justificacion = $('#justificacion-reingreso').val().trim();
            var archivo       = document.getElementById('archivo-reingreso').files[0];

            if (!/^\d+$/.test(cantidad) || Number(cantidad) < 1) { toastr.error('Cantidad debe ser un número entero mayor que cero'); return; }
            if (Number(cantidad) > actual.pendiente) { toastr.error('La cantidad no puede ser mayor a ' + actual.pendiente); return; }
            if (!fecha) { toastr.error('Fecha es requerida'); return; }
            if (fecha < actual.fechaIso) { toastr.error('La fecha no puede ser anterior a la salida (' + actual.fecha + ')'); return; }
            if (fecha > hoy()) { toastr.error('La fecha no puede ser futura'); return; }
            if (justificacion.length < 5) { toastr.error('Justificación debe tener al menos 5 caracteres'); return; }

            if (archivo) {
                if (!['application/pdf', 'image/jpeg', 'image/png'].includes(archivo.type)) {
                    toastr.error('Formato de archivo no permitido (PDF, JPG o PNG)');
                    return;
                }
                if (archivo.size > 5 * 1024 * 1024) { toastr.error('El archivo no puede pesar más de 5 MB'); return; }
            }

            var formData = new FormData();
            formData.append('id_salida_detalle', actual.id);
            formData.append('cantidad', cantidad);
            formData.append('fecha', fecha);
            formData.append('justificacion', justificacion);
            if (archivo) formData.append('archivo', archivo);

            openLoading();
            axios.post(urlAdmin + '/admin/reingreso/nuevo', formData)
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Reingreso registrado correctamente');
                        $('#modalReingreso').modal('hide');
                        recargar();
                    } else {
                        toastr.error(response.data.mensaje || 'Error al registrar');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Error al registrar');
                });
        }
    </script>

@endsection
