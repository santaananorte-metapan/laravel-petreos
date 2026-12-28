@extends('adminlte::page')

@section('title', 'Lista de Proyectos')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Lista de proyectos</h1>
            <p class="text-muted mb-0">Registre los proyectos y consulte cuáles están vigentes o cerrados.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nuevo proyecto
            </button>
        </div>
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
                        <h3 class="card-title mb-0" id="titulo-tabla">Proyectos vigentes</h3>

                        <div class="filtro-estado" role="group" aria-label="Filtrar por estado">
                            <button type="button" class="activo" data-filtro="vigente" onclick="cambiarFiltro('vigente')">
                                <i class="fas fa-folder-open mr-1"></i> Vigentes <span class="total" data-total="vigente"></span>
                            </button>
                            <button type="button" data-filtro="cerrado" onclick="cambiarFiltro('cerrado')">
                                <i class="fas fa-lock mr-1"></i> Cerrados <span class="total" data-total="cerrado"></span>
                            </button>
                            <button type="button" data-filtro="todos" onclick="cambiarFiltro('todos')">
                                <i class="fas fa-list mr-1"></i> Todos <span class="total" data-total="todos"></span>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Un solo modal para crear y editar --}}
        <div class="modal fade" id="modalProyecto">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form id="formulario-proyecto" onsubmit="event.preventDefault(); guardar();" autocomplete="off" novalidate>
                        <div class="modal-header">
                            <h4 class="modal-title"><i class="fas fa-folder-open mr-2 text-primary"></i><span id="titulo-modal">Nuevo proyecto</span></h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="id-proyecto">
                            <div class="form-group mb-0">
                                <label for="nombre-proyecto">Nombre del proyecto</label>
                                <textarea maxlength="800" rows="4" class="form-control" id="nombre-proyecto" autocomplete="off"
                                          placeholder="Nombre completo y código del proyecto"></textarea>
                                <small class="form-text text-muted">Máximo 800 caracteres.</small>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" id="btn-guardar">
                                <i class="fas fa-save mr-1"></i> Guardar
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
        const rutaTabla = "{{ url('/admin/proyecto/tabla/index') }}";
        const TITULOS = { vigente: 'Proyectos vigentes', cerrado: 'Proyectos cerrados', todos: 'Todos los proyectos' };
        let filtroActual = 'vigente';
        let guardando = false;

        $(document).ready(function () {
            cargarTabla();

            $('#modalProyecto').on('shown.bs.modal', function () { $('#nombre-proyecto').trigger('focus'); });

            // El nombre va en una sola línea: Enter guarda
            $('#nombre-proyecto').on('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); guardar(); }
            });
        });

        function cambiarFiltro(filtro) {
            filtroActual = filtro;
            $('.filtro-estado button').removeClass('activo').filter('[data-filtro="' + filtro + '"]').addClass('activo');
            $('#titulo-tabla').text(TITULOS[filtro]);
            cargarTabla();
        }

        // Carga la tabla y le aplica DataTable (también al cambiar el filtro y después de guardar)
        function cargarTabla() {
            var filtro = filtroActual;

            $('#tablaDatatable').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando proyectos...</div>');

            $.get(rutaTabla, { filtro: filtro })
                .done(function (html) {
                    if (filtro !== filtroActual) return; // ya se eligió otro filtro
                    $('#tablaDatatable').html(html);
                    $('[data-total]').each(function () { $(this).text($('#tabla').data(this.dataset.total)); });
                    iniciarDataTable();
                })
                .fail(function () {
                    if (filtro !== filtroActual) return;
                    $('#tablaDatatable').html('<div class="text-center text-danger py-5">No se pudo cargar la lista. Recargue la página.</div>');
                });
        }

        function iniciarDataTable() {
            $('#tabla').DataTable({
                paging: true,
                lengthChange: true,
                searching: true,
                ordering: true,
                order: [[0, 'asc']],
                info: true,
                autoWidth: false,
                responsive: true,
                pagingType: "full_numbers",
                columnDefs: [{ targets: 3, orderable: false, searchable: false }],
                lengthMenu: [[25, 50, 100, -1], [25, 50, 100, "Todo"]],
                language: {
                    sProcessing: "Procesando...",
                    sLengthMenu: "Mostrar _MENU_ registros",
                    sZeroRecords: "No se encontraron proyectos",
                    sEmptyTable: "No hay proyectos en esta lista",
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

            $('#tabla_length select').addClass('form-control form-control-sm');
            $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Nombre o código');
        }

        function abrirModal(editando) {
            $('#titulo-modal').text(editando ? 'Editar proyecto' : 'Nuevo proyecto');
            $('#modalProyecto').modal('show');
        }

        function modalAgregar() {
            document.getElementById('formulario-proyecto').reset();
            $('#id-proyecto').val('');
            abrirModal(false);
        }

        function informacion(id) {
            openLoading();

            axios.post(urlAdmin + '/admin/proyecto/informacion', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        $('#id-proyecto').val(response.data.info.id);
                        $('#nombre-proyecto').val(response.data.info.nombre);
                        abrirModal(true);
                    } else {
                        toastr.error('Proyecto no encontrado');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('No se pudo abrir el proyecto');
                });
        }

        function confirmarBorrar(id, boton) {
            Swal.fire({
                title: '¿Borrar proyecto?',
                text: $(boton).closest('tr').find('.celda-proyecto').text() + '. Esta acción no se puede deshacer.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, borrar'
            }).then(function (result) {
                if (result.value) borrar(id);
            });
        }

        function borrar(id) {
            openLoading();

            axios.post(urlAdmin + '/admin/proyecto/borrar', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Proyecto borrado');
                    } else if (response.data.success === 3) {
                        toastr.error('No se puede borrar: el proyecto ya tiene registros');
                    } else {
                        toastr.error('Proyecto no encontrado');
                    }
                    cargarTabla();
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('No se pudo borrar');
                });
        }

        function guardar() {
            if (guardando) return;

            var id = $('#id-proyecto').val();
            var nombre = $('#nombre-proyecto').val().replace(/\s*[\r\n]+\s*/g, ' ').trim();

            if (nombre === '') return toastr.error('Nombre es requerido');
            if (nombre.length > 800) return toastr.error('Nombre máximo 800 caracteres');

            var formData = new FormData();
            if (id) formData.append('id', id);
            formData.append('nombre', nombre);

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post(urlAdmin + (id ? '/admin/proyecto/editar' : '/admin/proyecto/nuevo'), formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success(id ? 'Proyecto actualizado' : 'Proyecto registrado');
                        $('#modalProyecto').modal('hide');
                        cargarTabla();
                    } else if (id && response.data.success === 2) {
                        toastr.error('Proyecto no encontrado');
                    } else {
                        toastr.error('No se pudo guardar');
                    }
                })
                .catch(function () {
                    toastr.error('No se pudo guardar');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar');
                });
        }
    </script>
@endsection
