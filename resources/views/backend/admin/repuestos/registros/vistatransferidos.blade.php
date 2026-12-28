@extends('adminlte::page')

@section('title', 'Cierre de Proyectos')

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Cierre de proyectos</h1>
        <p class="text-muted mb-0">Cierre los proyectos terminados o reabra los que aún no tienen materiales retirados.</p>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />

    @include('backend.nombreusuario')
@endsection

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                <div class="card tarjeta-admin">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                        <h3 class="card-title mb-0" id="titulo-tabla">Proyectos por cerrar</h3>

                        <div class="filtro-estado" role="group" aria-label="Elegir lista">
                            <button type="button" class="activo" data-lista="abiertos" onclick="cambiarLista('abiertos')">
                                <i class="fas fa-folder-open mr-1"></i> Por cerrar <span class="total">{{ $tipoproyecto->count() }}</span>
                            </button>
                            <button type="button" data-lista="cerrados" onclick="cambiarLista('cerrados')">
                                <i class="fas fa-lock mr-1"></i> Cerrados <span class="total">{{ $proyectosCerrados->count() }}</span>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">

                        {{-- Vigentes: se pueden cerrar --}}
                        <div id="lista-abiertos">
                            <table class="table table-bordered table-striped tabla-admin tabla-proyectos mb-0" id="tabla-abiertos">
                                <thead>
                                <tr>
                                    <th style="width: 75px">ID</th>
                                    <th>Proyecto</th>
                                    <th style="width: 135px">Opciones</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($tipoproyecto as $item)
                                    <tr>
                                        <td>{{ $item->id }}</td>
                                        <td data-order="{{ $item->nombre }}">
                                            <div class="celda-icono">
                                                <span class="icono-circulo"><i class="fas fa-folder-open"></i></span>
                                                <span class="celda-proyecto">{{ $item->nombre }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-primary btn-tabla" onclick="modalCerrar({{ $item->id }}, this)">
                                                <i class="fas fa-lock mr-1"></i> Cerrar proyecto
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Cerrados: se pueden reabrir si no tienen materiales retirados --}}
                        <div id="lista-cerrados" style="display: none">
                            <table class="table table-bordered table-striped tabla-admin tabla-proyectos mb-0" id="tabla-cerrados">
                                <thead>
                                <tr>
                                    <th style="width: 75px">ID</th>
                                    <th>Proyecto</th>
                                    <th style="width: 135px">Fecha de cierre</th>
                                    <th style="width: 165px">Opciones</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($proyectosCerrados as $p)
                                    <tr>
                                        <td>{{ $p->id }}</td>
                                        <td data-order="{{ $p->nombre }}">
                                            <div class="celda-icono">
                                                <span class="icono-circulo gris"><i class="fas fa-folder"></i></span>
                                                <span class="celda-proyecto">{{ $p->nombre }}</span>
                                            </div>
                                        </td>
                                        <td data-order="{{ $p->fecha_cierre }}">{{ $p->fecha_cierre ? date('d/m/Y', strtotime($p->fecha_cierre)) : '—' }}</td>
                                        <td data-order="{{ $p->puede_reabrir ? 0 : 1 }}">
                                            @if($p->puede_reabrir)
                                                <button type="button" class="btn btn-warning btn-tabla" onclick="reabrirProyecto({{ $p->id }}, this)">
                                                    <i class="fas fa-lock-open mr-1"></i> Reabrir
                                                </button>
                                            @else
                                                <small class="text-muted" title="No se puede reabrir: ya se retiraron materiales de este proyecto">
                                                    <i class="fas fa-lock mr-1"></i>Materiales ya retirados
                                                </small>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        {{-- Modal: datos del cierre --}}
        <div class="modal fade" id="modalCerrar">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form id="formulario-cerrar" onsubmit="event.preventDefault(); guardarTransferencia();" autocomplete="off" novalidate>
                        <div class="modal-header">
                            <h4 class="modal-title"><i class="fas fa-lock mr-2 text-primary"></i>Cerrar proyecto</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Cancelar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="id-proyecto">
                            <p class="font-weight-bold mb-3" id="nombre-proyecto"></p>

                            <div class="form-group">
                                <label for="fecha">Fecha de cierre <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha" style="max-width: 220px">
                                <small class="form-text text-muted">No puede ser anterior a la última salida o reingreso del proyecto.</small>
                            </div>

                            <div class="form-group mb-0">
                                <label for="descripcion">Descripción <span class="text-muted font-weight-normal">(opcional)</span></label>
                                <textarea class="form-control" rows="3" maxlength="800" id="descripcion" autocomplete="off"></textarea>
                            </div>

                            {{-- SI LO PIDEN LO VOY HABILITAR 23/05/2026 --}}
                            <div class="form-group mt-3" style="display:none;">
                                <label for="documento">Documento Acta de Cierre (opcional)</label>
                                <input type="file" id="documento" class="form-control"
                                       accept="image/jpeg, image/jpg, image/png, .pdf"/>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" id="btn-cerrar">
                                <i class="fas fa-lock mr-1"></i> Cerrar proyecto
                            </button>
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

    <script>
        const TITULOS = { abiertos: 'Proyectos por cerrar', cerrados: 'Proyectos cerrados' };
        let guardando = false;

        $(document).ready(function () {
            iniciarTabla('#tabla-abiertos', [[0, 'asc']], 2, 'No hay proyectos por cerrar');
            iniciarTabla('#tabla-cerrados', [[2, 'desc'], [0, 'desc']], null, 'No hay proyectos cerrados');

            // Al recargar después de reabrir se conserva la lista elegida
            if (location.hash === '#cerrados') cambiarLista('cerrados');
        });

        function iniciarTabla(tabla, orden, sinOrdenar, vacia) {
            $(tabla).DataTable({
                order: orden,
                autoWidth: false,
                pagingType: "full_numbers",
                columnDefs: sinOrdenar === null ? [] : [{ targets: sinOrdenar, orderable: false, searchable: false }],
                lengthMenu: [[25, 50, 100, -1], [25, 50, 100, "Todo"]],
                language: {
                    sLengthMenu: "Mostrar _MENU_ registros",
                    sZeroRecords: "No se encontraron proyectos",
                    sEmptyTable: vacia,
                    sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                    sInfoFiltered: "(filtrado de _MAX_)",
                    sSearch: "Buscar:",
                    oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
                    oAria: { sSortAscending: ": ordenar ascendente", sSortDescending: ": ordenar descendente" }
                },
                dom:
                    "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                    "<'table-responsive'tr>" +
                    "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });

            $(tabla + '_length select').addClass('form-control form-control-sm');
            $(tabla + '_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Nombre o código');
        }

        function cambiarLista(lista) {
            $('.filtro-estado button').removeClass('activo').filter('[data-lista="' + lista + '"]').addClass('activo');
            $('#titulo-tabla').text(TITULOS[lista]);
            $('#lista-abiertos').toggle(lista === 'abiertos');
            $('#lista-cerrados').toggle(lista === 'cerrados');
            history.replaceState(null, '', '#' + lista);
        }

        function nombreDe(boton) {
            return $(boton).closest('tr').find('.celda-proyecto').text();
        }

        // Fecha local (toJSON usa UTC y por la noche daría el día siguiente)
        function hoy() {
            var f = new Date();
            return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
        }

        // ── Cerrar proyecto ───────────────────────────────────────
        function modalCerrar(id, boton) {
            document.getElementById('formulario-cerrar').reset();
            $('#id-proyecto').val(id);
            $('#nombre-proyecto').text(nombreDe(boton));
            $('#fecha').val(hoy());
            $('#modalCerrar').modal('show');
        }

        function guardarTransferencia() {
            if (guardando) return;

            var fecha = $('#fecha').val();
            var descripcion = $('#descripcion').val().trim();
            var documento = document.getElementById('documento').files[0];

            if (fecha === '') return toastr.error('Fecha es requerida');
            if (descripcion.length > 800) return toastr.error('Descripción máximo 800 caracteres');
            if (documento && !documento.type.match('image/jpeg|image/png|application/pdf')) {
                return toastr.error('Formatos permitidos: .png .jpg .jpeg .pdf');
            }

            var formData = new FormData();
            formData.append('fecha', fecha);
            formData.append('descripcion', descripcion);
            formData.append('idproyecto', $('#id-proyecto').val());
            if (documento) formData.append('documento', documento);

            guardando = true;
            var boton = $('#btn-cerrar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Cerrando...');

            axios.post(urlAdmin + '/admin/generar/salida/transferencia', formData)
                .then(function (response) {
                    var r = response.data;
                    if (r.success === 3) {
                        $('#modalCerrar').modal('hide');
                        avisar('success', 'Proyecto cerrado', 'El proyecto se cerró correctamente.', true);
                    } else if (r.success === 1) {
                        $('#modalCerrar').modal('hide');
                        avisar('info', 'Ya estaba cerrado', 'Este proyecto ya fue cerrado anteriormente.', true);
                    } else if (r.success === 2) {
                        // El modal sigue abierto para corregir la fecha
                        avisar('warning', 'Fecha de cierre inválida',
                            'El último movimiento del proyecto es del ' + r.ultima_salida + '. La fecha de cierre (' + r.fecha_cierre + ') no puede ser anterior.');
                    } else {
                        toastr.error('No se pudo cerrar el proyecto');
                    }
                })
                .catch(function () {
                    toastr.error('No se pudo cerrar el proyecto');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-lock mr-1"></i> Cerrar proyecto');
                });
        }

        // ── Reabrir proyecto ──────────────────────────────────────
        function reabrirProyecto(id, boton) {
            Swal.fire({
                title: '¿Reabrir proyecto?',
                text: nombreDe(boton) + '. Volverá a estar vigente y se eliminará el inventario guardado al cerrarlo.',
                type: 'question',
                showCancelButton: true,
                confirmButtonColor: '#007bff',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, reabrir'
            }).then(function (result) {
                if (!result.value) return;
                openLoading();

                axios.post(urlAdmin + '/admin/proyectos/reabrir', { id: id })
                    .then(function (response) {
                        closeLoading();
                        var r = response.data;
                        if (r.success === 1) {
                            avisar('success', 'Proyecto reabierto', 'El proyecto vuelve a estar vigente.', true);
                        } else if (r.success === 2) {
                            avisar('warning', 'No se puede reabrir', r.msg, true);
                        } else if (r.success === 0) {
                            avisar('info', 'Ya estaba abierto', 'El proyecto no existe o ya está vigente.', true);
                        } else {
                            toastr.error('No se pudo reabrir el proyecto');
                        }
                    })
                    .catch(function () {
                        closeLoading();
                        toastr.error('No se pudo reabrir el proyecto');
                    });
            });
        }

        function avisar(tipo, titulo, texto, recargar) {
            Swal.fire({
                title: titulo,
                text: texto,
                type: tipo,
                confirmButtonColor: '#007bff',
                confirmButtonText: 'Aceptar',
                allowOutsideClick: !recargar
            }).then(function () {
                if (recargar) location.reload();
            });
        }
    </script>
@endsection
