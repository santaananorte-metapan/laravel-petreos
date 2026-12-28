@extends('adminlte::page')

@section('title', 'Unidad de Medida')

@section('content_header')
    <h1>Unidad de Medida</h1>
@stop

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
        /* Estas columnas miden lo que mide su contenido; la medida toma el resto */
        .tabla-azul .columna-ajustada { width: 1%; }
        .tabla-azul thead th.columna-ajustada.text-right { padding-right: 30px; }

        .modal-azul { background: #2156af; }
        .modal-azul .modal-title, .modal-azul .close { color: #fff; }
    </style>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-info">
                <div class="seccion-header">
                    <h3><i class="fas fa-ruler mr-2"></i>Medidas registradas</h3>
                    <button type="button" onclick="modalAgregar()" class="btn btn-light btn-sm">
                        <i class="fas fa-plus mr-1"></i> Nueva Medida
                    </button>
                </div>
                <div class="card-body" id="tablaDatatable"></div>
            </div>
        </div>
    </section>

    {{-- ══ Modal: nueva / editar ══ --}}
    <div class="modal fade" id="modalMedida" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title" id="titulo-medida"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form onsubmit="event.preventDefault(); guardar();">
                    <div class="modal-body">
                        <input type="hidden" id="id-medida">
                        <label class="field-label" for="nombre-medida">Medida <span class="text-danger">*</span></label>
                        <input type="text" maxlength="100" class="form-control" id="nombre-medida" autocomplete="off" placeholder="Ej: GALON">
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

    {{-- Esta página usa SweetAlert2 v8: el ícono se indica con "type" --}}
    <script>
        $(function () {
            cargarTabla();
            $('#modalMedida').on('shown.bs.modal', function () { $('#nombre-medida').trigger('focus'); });
        });

        // ── Listado ───────────────────────────────────────────────
        // Después de un cambio: misma búsqueda, orden y página
        function recargar() {
            if (!$.fn.DataTable.isDataTable('#tabla')) { cargarTabla(); return; }
            var t = $('#tabla').DataTable();
            cargarTabla({ busqueda: t.search(), pagina: t.page(), largo: t.page.len(), orden: t.order() });
        }

        function cargarTabla(previo) {
            $.get("{{ url('/admin/unidadmedida/tabla/index') }}")
                .done(function (html) {
                    $('#tablaDatatable').html(html);
                    iniciarTabla(previo);
                })
                .fail(function () {
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudo cargar el listado. Recargue la página.</div>');
                });
        }

        function iniciarTabla(previo) {
            var tabla = $('#tabla').DataTable({
                order: previo ? previo.orden : [[0, 'asc']],
                columnDefs: [{ targets: -1, orderable: false, searchable: false }],
                autoWidth: false,
                responsive: false,
                pageLength: previo ? previo.largo : 50,
                pagingType: 'full_numbers',
                lengthMenu: [[50, 100, -1], [50, 100, 'Todo']],
                language: {
                    sLengthMenu: 'Mostrar _MENU_ registros',
                    sZeroRecords: 'No se encontraron resultados',
                    sEmptyTable: 'Todavía no hay medidas registradas',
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

        function explicarBloqueo(boton) {
            avisar('Medida en uso', '"' + boton.dataset.nombre + '" está asignada a ' + boton.dataset.total +
                (boton.dataset.total === '1' ? ' material' : ' materiales') + ', por eso no se puede editar ni borrar.');
        }

        // ── Nueva / editar ────────────────────────────────────────
        function abrirModal(titulo, icono, id, nombre) {
            $('#titulo-medida').html('<i class="fas ' + icono + ' mr-2"></i>' + titulo);
            $('#id-medida').val(id);
            $('#nombre-medida').val(nombre);
            $('#modalMedida').modal('show');
        }

        function modalAgregar() { abrirModal('Nueva Medida', 'fa-plus', '', ''); }

        function modalEditar(boton) { abrirModal('Editar Medida', 'fa-edit', boton.dataset.id, boton.dataset.nombre); }

        function guardar() {
            var id = $('#id-medida').val(), medida = $('#nombre-medida').val().trim();
            if (!medida) { toastr.error('Medida es requerida'); return; }

            openLoading();
            axios.post(urlAdmin + '/admin/unidadmedida/' + (id ? 'editar' : 'nuevo'), id ? { id: id, medida: medida } : { medida: medida })
                .then(function (response) {
                    closeLoading();
                    var r = response.data;
                    if (r.success === 1) {
                        toastr.success(id ? 'Actualizada correctamente' : 'Registrada correctamente');
                        $('#modalMedida').modal('hide');
                        recargar();
                        return;
                    }
                    toastr.error(r.msg || 'Error al guardar');
                    if (r.success === 2 || r.success === 3) { $('#modalMedida').modal('hide'); recargar(); }
                })
                .catch(function () { closeLoading(); toastr.error('Error al guardar'); });
        }

        // ── Borrar ────────────────────────────────────────────────
        function borrar(boton) {
            var d = boton.dataset;
            Swal.fire({
                title: '¿Borrar unidad de medida?',
                text: 'Se borrará "' + d.nombre + '". Esta acción no se puede deshacer.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, borrar',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (!result.value) return;
                openLoading();
                axios.post(urlAdmin + '/admin/unidadmedida/borrar', { id: d.id })
                    .then(function (response) {
                        closeLoading();
                        var r = response.data;
                        if (r.success === 1) toastr.success('Borrada correctamente');
                        else if (r.success === 3) avisar('No se puede borrar', r.msg);
                        else toastr.error(r.msg || 'Error al borrar');
                        recargar();
                    })
                    .catch(function () { closeLoading(); toastr.error('Error al borrar'); });
            });
        }
    </script>
@endsection
