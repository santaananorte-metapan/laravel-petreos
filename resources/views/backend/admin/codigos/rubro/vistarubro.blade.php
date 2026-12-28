@extends('adminlte::page')

@section('title', 'Rubro')

@section('content_header')
    <h1>Rubro</h1>
@stop


{{-- Activa plugins que necesitas --}}
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />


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
        #tabla .btn-nivel { min-width: 90px; text-align: left; }
    </style>

    <div id="divcontenedor">

        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-list mr-2"></i>Listado de Rubros</h3>
                        <button type="button" onclick="modalAgregar()" class="btn btn-light btn-sm">
                            <i class="fas fa-plus mr-1"></i> Nuevo Rubro
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div id="tablaDatatable">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal fade" id="modalAgregar">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header modal-azul">
                        <h4 class="modal-title">Nuevo Rubro</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); nuevo();">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="form-group">
                                            <label>Código <span style="color: red">*</span> </label>
                                            <input type="text" maxlength="100" class="form-control" id="codigo-nuevo" autocomplete="off">
                                        </div>

                                        <div class="form-group">
                                            <label>Nombre <span style="color: red">*</span> </label>
                                            <input type="text" maxlength="800" class="form-control" id="nombre-nuevo" autocomplete="off">
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-success" onclick="nuevo()">Guardar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- modal editar -->
        <div class="modal fade" id="modalEditar">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header modal-azul">
                        <h4 class="modal-title">Editar</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>


                    <div class="modal-body">

                        {{-- Alerta: tiene materiales asignados --}}
                        <div id="alerta-materiales" class="alert alert-warning d-none" role="alert">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>No se puede editar.</strong>
                            Este rubro tiene cuentas con objetos específicos que ya tienen materiales asignados.
                            Desvincule primero los materiales asociados para poder modificarlo.
                        </div>

                        <form id="formulario-editar" onsubmit="event.preventDefault(); editar();">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="form-group">
                                            <input type="hidden" id="id-editar">
                                        </div>

                                        <div class="form-group">
                                            <label>Código <span style="color: red">*</span></label>
                                            <input type="text" maxlength="100" class="form-control"
                                                   id="codigo-editar" autocomplete="off">
                                        </div>

                                        <div class="form-group">
                                            <label>Nombre <span style="color: red">*</span></label>
                                            <input type="text" maxlength="800" class="form-control"
                                                   id="nombre-editar" autocomplete="off">
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" id="btn-guardar-editar" class="btn btn-success" onclick="editar()">Guardar</button>
                    </div>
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
        $(function () {
            const ruta = "{{ url('/admin/rubro/tabla/index') }}";

            function initDataTable() {
                // Si ya hay instancia, destrúyela antes de re-crear
                if ($.fn.DataTable.isDataTable('#tabla')) {
                    $('#tabla').DataTable().destroy();
                }

                // Inicializa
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
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron resultados",
                        sEmptyTable: "Ningún dato disponible en esta tabla",
                        sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_ registros)",
                        sSearch: "Buscar:",
                        oPaginate: {sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior"},
                        oAria: {sSortAscending: ": Orden ascendente", sSortDescending: ": Orden descendente"}
                    },
                    dom:
                        "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "tr" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                // Estilitos
                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').css('display', 'inline-block');
            }

            function cargarTabla() {
                $('#tablaDatatable').load(ruta, function () {
                    // AQUI debe existir exactamente un <table id="tabla"> en la parcial
                    initDataTable();
                });
            }

            // Primera carga
            cargarTabla();

            // Exponer recarga para tus flujos (crear/editar)
            window.recargar = function () {
                cargarTabla();
            };
        });
    </script>

    <script>

        function recargar(){
            var ruta = "{{ url('/admin/rubro/tabla/index') }}";
            $('#tablaDatatable').load(ruta);
        }

        function modalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
        }

        function nuevo(){

            var codigo = document.getElementById('codigo-nuevo').value;
            var nombre = document.getElementById('nombre-nuevo').value;
            if(codigo === ''){
                toastr.error('Código es requerido');
                return;
            }

            if(nombre === ''){
                toastr.error('Nombre es requerido');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('nombre', nombre);
            formData.append('codigo', codigo);

            axios.post(urlAdmin+'/admin/rubro/nuevo', formData, {
            })
                .then((response) => {
                    closeLoading();
                    if(response.data.success === 1){
                        toastr.success('Registrado correctamente');
                        $('#modalAgregar').modal('hide');
                        recargar();
                    }
                    else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al registrar');
                    closeLoading();
                });
        }

        function informacion(id) {
            openLoading();
            document.getElementById('formulario-editar').reset();

            // Limpiar estado anterior
            $('#alerta-materiales').addClass('d-none');
            $('#formulario-editar input').prop('disabled', false);
            $('#btn-guardar-editar').prop('disabled', false).show();

            axios.post(urlAdmin + '/admin/rubro/informacion', { id: id })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        var info            = response.data.info;
                        var tieneMateriales = response.data.tiene_materiales;

                        $('#id-editar').val(info.id);
                        $('#nombre-editar').val(info.nombre);
                        $('#codigo-editar').val(info.codigo);

                        if (tieneMateriales) {
                            $('#alerta-materiales').removeClass('d-none');
                            $('#formulario-editar input').prop('disabled', true);
                            $('#btn-guardar-editar').prop('disabled', true).hide();
                        }

                        $('#modalEditar').modal('show');
                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function borrar(id){
            Swal.fire({
                title: '¿Borrar rubro?',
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
                axios.post(urlAdmin+'/admin/rubro/borrar', { id: id })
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

        function editar(){
            var id = document.getElementById('id-editar').value;
            var nombre = document.getElementById('nombre-editar').value;
            var codigo = document.getElementById('codigo-editar').value;

            if(nombre === ''){
                toastr.error('Nombre es requerido');
                return;
            }

            if(codigo === ''){
                toastr.error('Código es requerido');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('nombre', nombre);
            formData.append('codigo', codigo);

            axios.post(urlAdmin+'/admin/rubro/editar', formData, {
            })
                .then((response) => {
                    closeLoading();

                    if(response.data.success === 1){
                        toastr.success('Actualizado correctamente');
                        $('#modalEditar').modal('hide');
                        recargar();
                    }
                    else {
                        toastr.error('Error al actualizar');
                    }

                })
                .catch((error) => {
                    toastr.error('Error al actualizar');
                    closeLoading();
                });
        }


    </script>


@endsection
