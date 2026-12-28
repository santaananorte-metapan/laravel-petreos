@extends('adminlte::page')

@section('title', 'Objeto Específico')

@section('content_header')
    <h1>Objetos Específicos</h1>
    <ol class="breadcrumb bg-transparent p-0 mt-2 mb-0">
        <li class="breadcrumb-item"><a href="{{ route('admin.rubro.index') }}">Rubros</a></li>
        <li class="breadcrumb-item">
            <a href="{{ route('admin.cuenta.index', ['rubro' => $cuentaActual->id_rubro]) }}">{{ $cuentaActual->rubro->codigo }} — {{ $cuentaActual->rubro->nombre }}</a>
        </li>
        <li class="breadcrumb-item active">{{ $cuentaActual->codigo }} — {{ $cuentaActual->nombre }}</li>
    </ol>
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
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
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

        .tabla-azul thead th {
            background: #2f6bc9; color: #fff; font-size: 11px; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase;
            border-color: #2f6bc9; padding: 10px 12px; white-space: nowrap;
        }
        .tabla-azul tbody td { vertical-align: middle; font-size: 14px; padding: 9px 12px; }

        .modal-azul { background: #2156af; }
        .modal-azul .modal-title, .modal-azul .close { color: #fff; }

        /* La columna Opciones mide lo que miden sus botones */
        #tabla .columna-opciones { width: 1%; white-space: nowrap; }
    </style>

    <div id="divcontenedor">

        <section class="content-header">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <a href="{{ route('admin.cuenta.index', ['rubro' => $cuentaActual->id_rubro]) }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver a Cuentas
                    </a>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-list mr-2"></i>Objetos específicos de la cuenta {{ $cuentaActual->codigo }} — {{ $cuentaActual->nombre }}</h3>
                        <button type="button" onclick="modalAgregar()" class="btn btn-light btn-sm">
                            <i class="fas fa-plus mr-1"></i> Nuevo Objeto Específico
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="col-md-12">
                            <div id="tablaDatatable"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ Modal Agregar ══ --}}
        <div class="modal fade" id="modalAgregar" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header modal-azul">
                        <h4 class="modal-title">
                            <i class="fas fa-plus-square mr-2"></i>Nuevo Objeto Específico
                        </h4>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); nuevo();">
                            <div class="row">

                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Cuenta <span class="text-danger">*</span>
                                        </label>
                                        <select id="id_cuenta-nuevo" class="form-control" style="width:100%">
                                            <option value="">— Seleccione una cuenta —</option>
                                            @foreach($cuentas as $cuenta)
                                                <option value="{{ $cuenta->id }}">
                                                    {{ $cuenta->codigo }} — {{ $cuenta->nombre }}
                                                    ({{ $cuenta->rubro->codigo }} - {{ $cuenta->rubro->nombre }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Código <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" maxlength="100" class="form-control"
                                               id="codigo-nuevo" autocomplete="off"
                                               placeholder="Código">
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Nombre <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" maxlength="800" class="form-control"
                                               id="nombre-nuevo" autocomplete="off"
                                               placeholder="Nombre del objeto específico">
                                    </div>
                                </div>

                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i>Cerrar
                        </button>
                        <button type="button" class="btn btn-success" onclick="nuevo()">
                            <i class="fas fa-save mr-1"></i>Guardar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ══ Modal Editar ══ --}}
        <div class="modal fade" id="modalEditar" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header modal-azul">
                        <h4 class="modal-title">
                            <i class="fas fa-edit mr-2"></i>Editar Objeto Específico
                        </h4>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                        {{-- Alerta: tiene materiales asignados --}}
                        <div id="alerta-materiales" class="alert alert-warning d-none" role="alert">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>No se puede editar.</strong>
                            Este objeto específico ya tiene materiales asignados.
                        </div>

                        <form id="formulario-editar" onsubmit="event.preventDefault(); editar();">
                            <input type="hidden" id="id-editar">
                            <div class="row">

                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Cuenta <span class="text-danger">*</span>
                                        </label>
                                        <select id="id_cuenta-editar" class="form-control" style="width:100%">
                                            <option value="">— Seleccione una cuenta —</option>
                                            @foreach($cuentas as $cuenta)
                                                <option value="{{ $cuenta->id }}">
                                                    {{ $cuenta->codigo }} — {{ $cuenta->nombre }}
                                                    ({{ $cuenta->rubro->codigo }} - {{ $cuenta->rubro->nombre }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Código <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" maxlength="100" class="form-control"
                                               id="codigo-editar" autocomplete="off"
                                               placeholder="Código">
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Nombre <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" maxlength="800" class="form-control"
                                               id="nombre-editar" autocomplete="off"
                                               placeholder="Nombre del objeto específico">
                                    </div>
                                </div>

                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i>Cerrar
                        </button>
                        <button type="button" id="btn-guardar-editar" class="btn btn-success" onclick="editar()">
                            <i class="fas fa-save mr-1"></i>Guardar cambios
                        </button>
                    </div>
                </div>
            </div>
        </div>


    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>

    <script>
        $(function () {

            // ── Select2 inicializado en shown para que dropdownParent funcione ──
            $('#modalAgregar').on('shown.bs.modal', function () {
                if (!$('#id_cuenta-nuevo').hasClass('select2-hidden-accessible')) {
                    $('#id_cuenta-nuevo').select2({
                        theme: 'bootstrap-5',
                        placeholder: '— Seleccione una cuenta —',
                        allowClear: true,
                        dropdownParent: $('#modalAgregar'),
                        language: { noResults: function () { return 'No encontrado'; } }
                    });
                }
            });

            $('#modalEditar').on('shown.bs.modal', function () {
                if (!$('#id_cuenta-editar').hasClass('select2-hidden-accessible')) {
                    $('#id_cuenta-editar').select2({
                        theme: 'bootstrap-5',
                        placeholder: '— Seleccione una cuenta —',
                        allowClear: true,
                        dropdownParent: $('#modalEditar'),
                        language: { noResults: function () { return 'No encontrado'; } }
                    });
                }
            });

            // ── DataTable ─────────────────────────────────────────────
            const ruta = "{{ url('/admin/objetoespecifico/tabla/index') . '?cuenta=' . $cuentaActual->id }}";

            function initDataTable() {
                if ($.fn.DataTable.isDataTable('#tabla')) {
                    $('#tabla').DataTable().destroy();
                }
                $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    columnDefs: [{ targets: -1, orderable: false, searchable: false }],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    lengthMenu: [[100, 150, -1], [100, 150, "Todo"]],
                    language: {
                        sProcessing:   "Procesando...",
                        sLengthMenu:   "Mostrar _MENU_ registros",
                        sZeroRecords:  "No se encontraron resultados",
                        sEmptyTable:   "Ningún dato disponible en esta tabla",
                        sInfo:         "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty:    "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_ registros)",
                        sSearch:       "Buscar:",
                        oPaginate: {
                            sFirst: "Primero", sLast: "Último",
                            sNext: "Siguiente", sPrevious: "Anterior"
                        }
                    },
                    dom:
                        "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "tr" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });
                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').css('display', 'inline-block');
            }

            function cargarTabla() {
                $('#tablaDatatable').load(ruta, function () {
                    initDataTable();
                });
            }

            cargarTabla();
            window.recargar = function () { cargarTabla(); };
        });

        // ── Abrir modal agregar ────────────────────────────────────────
        function modalAgregar() {
            document.getElementById('formulario-nuevo').reset();
            $('#id_cuenta-nuevo').val('{{ $cuentaActual->id }}').trigger('change');
            $('#modalAgregar').modal('show');
        }

        // ── Guardar nuevo ──────────────────────────────────────────────
        function nuevo() {
            var id_cuenta = $('#id_cuenta-nuevo').val();
            var codigo    = $('#codigo-nuevo').val().trim();
            var nombre    = $('#nombre-nuevo').val().trim();

            if (!id_cuenta) { toastr.error('Cuenta es requerida'); return; }
            if (!codigo)    { toastr.error('Código es requerido'); return; }
            if (!nombre)    { toastr.error('Nombre es requerido'); return; }

            openLoading();
            var formData = new FormData();
            formData.append('id_cuenta', id_cuenta);
            formData.append('codigo',    codigo);
            formData.append('nombre',    nombre);

            axios.post(urlAdmin + '/admin/objetoespecifico/nuevo', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Registrado correctamente');
                        $('#modalAgregar').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch(() => { closeLoading(); toastr.error('Error al registrar'); });
        }

        // ── Cargar info para editar ────────────────────────────────────────
        function informacion(id) {
            openLoading();
            document.getElementById('formulario-editar').reset();

            // Limpiar estado anterior del modal
            $('#alerta-materiales').addClass('d-none');
            $('#formulario-editar input, #formulario-editar select').prop('disabled', false);
            $('#btn-guardar-editar').prop('disabled', false).show();

            axios.post(urlAdmin + '/admin/objetoespecifico/informacion', { id: id })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        var info            = response.data.info;
                        var tieneMateriales = response.data.tiene_materiales;

                        $('#id-editar').val(info.id);
                        $('#codigo-editar').val(info.codigo);
                        $('#nombre-editar').val(info.nombre);

                        $('#modalEditar').modal('show');

                        $('#modalEditar').one('shown.bs.modal', function () {
                            $('#id_cuenta-editar').val(info.id_cuenta).trigger('change');

                            if (tieneMateriales) {
                                // Mostrar alerta y bloquear campos + botón
                                $('#alerta-materiales').removeClass('d-none');
                                $('#formulario-editar input, #formulario-editar select').prop('disabled', true);
                                $('#btn-guardar-editar').prop('disabled', true).hide();
                            }
                        });

                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(() => { closeLoading(); toastr.error('Información no encontrada'); });
        }

        function borrar(id){
            Swal.fire({
                title: '¿Borrar objeto específico?',
                text: 'Esta acción no se puede deshacer.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, borrar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if(!result.value){ return; }

                openLoading();
                axios.post(urlAdmin+'/admin/objetoespecifico/borrar', { id: id })
                    .then((response) => {
                        closeLoading();
                        if(response.data.success === 1){
                            toastr.success('Borrado correctamente');
                            recargar();
                        }
                        else if(response.data.success === 3){
                            toastr.warning(response.data.msg);
                            recargar();
                        }
                        else {
                            toastr.error(response.data.msg || 'Error al borrar');
                        }
                    })
                    .catch(() => {
                        closeLoading();
                        toastr.error('Error al borrar');
                    });
            });
        }

        // ── Guardar edición ────────────────────────────────────────────
        function editar() {
            var id        = $('#id-editar').val();
            var id_cuenta = $('#id_cuenta-editar').val();
            var codigo    = $('#codigo-editar').val().trim();
            var nombre    = $('#nombre-editar').val().trim();

            if (!id_cuenta) { toastr.error('Cuenta es requerida'); return; }
            if (!codigo)    { toastr.error('Código es requerido'); return; }
            if (!nombre)    { toastr.error('Nombre es requerido'); return; }

            openLoading();
            var formData = new FormData();
            formData.append('id',        id);
            formData.append('id_cuenta', id_cuenta);
            formData.append('codigo',    codigo);
            formData.append('nombre',    nombre);

            axios.post(urlAdmin + '/admin/objetoespecifico/editar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Actualizado correctamente');
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Error al actualizar');
                    }
                })
                .catch(() => { closeLoading(); toastr.error('Error al actualizar'); });
        }
    </script>
@endsection
