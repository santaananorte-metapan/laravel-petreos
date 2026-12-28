@extends('adminlte::page')

@section('title', 'Catálogo de Materiales')

@section('content_header')
    <h1>Catálogo de Materiales</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/estiloToggle.css') }}" type="text/css" rel="stylesheet"/>

    @include('backend.nombreusuario')
@endsection

@section('css')
    <style>
        /* ══ Fix Select2 + modal (z-index, tamaño y búsqueda) ══════════════════ */
        .select2-container--open,
        .select2-dropdown,
        .select2-dropdown--below,
        .select2-dropdown--above { z-index: 99999 !important; }
        .select2-dropdown { box-sizing: border-box !important; }

        /* Selection (campo cerrado) alineado con .form-control de Bootstrap */
        .modal .select2-container--bootstrap-5 .select2-selection { min-height: 38px !important; }
        .modal .select2-container--bootstrap-5 .select2-selection--single {
            height: 38px !important;
            padding: 0.375rem 2.25rem 0.375rem 0.75rem !important;
            display: flex !important;
            align-items: center !important;
        }
        .modal .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding: 0 !important; line-height: 1.5 !important; color: #212529 !important;
        }
        .modal .select2-container--bootstrap-5 .select2-selection--single .select2-selection__placeholder {
            color: #6c757d !important;
        }
        .modal .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: 36px !important; top: 1px !important; right: 6px !important;
        }

        /* Campo de búsqueda del dropdown */
        .select2-search--dropdown { padding: 8px !important; }
        .select2-search--dropdown .select2-search__field {
            width: 100% !important;
            padding: 6px 10px !important;
            border: 1px solid #ced4da !important;
            border-radius: 4px !important;
            font-size: 13px !important;
            box-sizing: border-box !important;
            pointer-events: auto !important;
            user-select: text !important;
            -webkit-user-select: text !important;
            cursor: text !important;
        }
        .select2-search--dropdown .select2-search__field:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59,130,246,.15) !important;
            outline: none !important;
        }

        /* Opciones del dropdown */
        .select2-container--bootstrap-5 .select2-results__option {
            font-size: 13px !important; padding: 6px 12px !important;
        }
        .select2-container--bootstrap-5 .select2-results__option--highlighted {
            background-color: #3b82f6 !important; color: #fff !important;
        }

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
        /* Estas columnas miden lo que mide su contenido */
        .tabla-azul .columna-ajustada { width: 1%; }
        .tabla-azul { min-width: 900px; }
        .tabla-azul .celda-material { font-weight: 600; min-width: 260px; overflow-wrap: anywhere; }
        .tabla-azul .celda-objeto { min-width: 220px; font-size: 13px; }

        /* Juntar solo aparece en la vista de repetidos */
        .btn-juntar { display: none; }
        .ver-repetidos .btn-juntar { display: inline-block; }

        .resumen { display: flex; flex-wrap: wrap; margin-bottom: 18px; }
        .resumen > div { flex: 0 1 260px; background: #fff; border-left: 4px solid #2156af; border-radius: 6px; padding: 10px 14px; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .resumen b { font-size: 22px; }

        .modal-azul { background: #2156af; }
        .modal-azul .modal-title, .modal-azul .close { color: #fff; }
    </style>
@stop

@section('content')

    <section class="content">
        <div class="container-fluid">
            <div class="resumen">
                <div>
                    <span class="field-label">Materiales registrados</span>
                    <b id="total-materiales">{{ number_format($totalMateriales) }}</b>
                </div>
            </div>

            <div class="card card-info">
                <div class="seccion-header">
                    <h3><i class="fas fa-boxes mr-2"></i>Listado de materiales</h3>
                    <div>
                        <button type="button" id="btn-repetidos" onclick="alternarRepetidos()" class="btn btn-warning btn-sm mr-1" style="display: none"></button>
                        <button type="button" onclick="modalAgregar()" class="btn btn-light btn-sm">
                            <i class="fas fa-plus mr-1"></i> Nuevo Material
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="aviso-repetidos" class="alert alert-light border" style="display: none">
                        <i class="fas fa-clone mr-1"></i> Materiales registrados más de una vez, con el mismo nombre, medida y marca.
                        Use <b>Juntar</b> para dejar uno solo con todos los movimientos.
                    </div>
                    <div id="tablaDatatable"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ══ Modal: nuevo / editar ══ --}}
    <div class="modal fade" id="modalMaterial">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title" id="titulo-material"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form onsubmit="event.preventDefault(); guardar();">
                    <div class="modal-body">
                        <input type="hidden" id="id-material">
                        <div class="form-group">
                            <label class="field-label" for="nombre-material">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nombre-material" maxlength="300" autocomplete="off" oninput="contarCaracteres()">
                            <small class="text-muted d-block text-right" id="contador-nombre">0/300</small>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="field-label" for="marca-material">Marca o modelo <span class="font-weight-normal">(opcional)</span></label>
                                <input type="text" class="form-control" id="marca-material" maxlength="100" autocomplete="off" placeholder="Ej: TRUPER">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="field-label" for="select-unidad">Unidad de medida <span class="text-danger">*</span></label>
                                <select class="form-control" id="select-unidad" style="width:100%">
                                    <option value="">Seleccione una opción...</option>
                                    @foreach($lUnidad as $sel)
                                        <option value="{{ $sel->id }}">{{ $sel->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="field-label" for="select-objeto">Objeto específico <span class="text-danger">*</span></label>
                            <select class="form-control" id="select-objeto" style="width:100%">
                                <option value="">Seleccione una opción...</option>
                                @foreach($lObjetoEspecifico as $obj)
                                    <option value="{{ $obj->id }}">{{ $obj->codigo }} — {{ $obj->nombre }}@if($obj->cuenta) ({{ $obj->cuenta->nombre }})@endif</option>
                                @endforeach
                            </select>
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

    {{-- ══ Modal: juntar repetidos ══ --}}
    <div class="modal fade" id="modalJuntar">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header modal-azul">
                    <h4 class="modal-title"><i class="fas fa-compress-alt mr-2"></i>Juntar materiales repetidos</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="font-weight-bold mb-2" id="nombre-juntar" style="overflow-wrap: anywhere"></p>
                    <p class="mb-2">Elija cuál conservar. Las entradas de los demás, con sus salidas y reservas, pasan a ese.</p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover tabla-azul w-100" style="min-width: 0">
                            <thead>
                            <tr>
                                <th class="columna-ajustada">Conservar</th>
                                <th class="columna-ajustada">ID</th>
                                <th>Objeto Específico</th>
                                <th class="columna-ajustada">Entradas</th>
                                <th class="columna-ajustada">Cantidad</th>
                            </tr>
                            </thead>
                            <tbody id="filas-juntar"></tbody>
                        </table>
                    </div>
                    <p class="font-weight-bold mb-1" id="resultado-juntar"></p>
                    <small class="text-danger">Los demás registros se borran del catálogo. Esta acción no se puede deshacer.</small>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="juntar()"><i class="fas fa-compress-alt mr-1"></i> Juntar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/theme.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>

        // ══════════════════════════════════════════════════════════════════════
        // FIX DEFINITIVO: el modal de Bootstrap captura el foco con _enforceFocus
        // y se lo roba al campo de búsqueda de Select2 (que vive en el <body>).
        // Esto causaba que no se pudiera escribir, sobre todo con zoom > 100%.
        // Lo desactivamos una sola vez. Cubre Bootstrap 4 (_enforceFocus),
        // Bootstrap 3 (enforceFocus) y Bootstrap 5 (_focustrap) por si acaso.
        // ══════════════════════════════════════════════════════════════════════
        if (typeof $ !== 'undefined' && $.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
            var __modalProto = $.fn.modal.Constructor.prototype;
            if (__modalProto._enforceFocus) { __modalProto._enforceFocus = function () {}; } // BS4 / AdminLTE 3
            if (__modalProto.enforceFocus)  { __modalProto.enforceFocus  = function () {}; } // BS3
            if (__modalProto._focustrap)    { __modalProto._focustrap = { activate: function(){}, deactivate: function(){} }; } // BS5
        }

        $(function () {
            // El foco va al buscador del Select2 al abrirlo
            $(document).on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });

            // body como padre: evita que el modal corte la lista, sobre todo con zoom
            $('#select-unidad, #select-objeto').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('body'),
                language: { noResults: function () { return 'No encontrado'; } },
                width: '100%'
            });

            $('#modalMaterial').on('shown.bs.modal', function () { $('#nombre-material').trigger('focus'); });

            cargarTabla();
        });

        // ── Repetidos ─────────────────────────────────────────────
        var soloRepetidos = false;

        $.fn.dataTable.ext.search.push(function (settings, datos, indice) {
            return !soloRepetidos || settings.aoData[indice].nTr.hasAttribute('data-repetido');
        });

        function alternarRepetidos() {
            soloRepetidos = !soloRepetidos;
            pintarRepetidos();
            // Por nombre, para que cada repetido quede junto al otro
            $('#tabla').DataTable().search('').order([[1, 'asc']]).draw();
        }

        function pintarRepetidos() {
            var total = Number($('#tabla').data('repetidos')) || 0;
            if (!total) soloRepetidos = false; // ya no queda ninguno
            $('#btn-repetidos').toggle(total > 0).html(soloRepetidos
                ? '<i class="fas fa-list mr-1"></i> Ver todos'
                : '<i class="fas fa-clone mr-1"></i> Ver repetidos (' + total + ')');
            $('#aviso-repetidos').toggle(soloRepetidos);
            $('#tablaDatatable').toggleClass('ver-repetidos', soloRepetidos);
        }

        // ── Juntar repetidos ──────────────────────────────────────
        function abrirJuntar(boton) {
            var grupo = $(boton).closest('tr').data('grupo');
            var filas = $($('#tabla').DataTable().rows().nodes()).filter('[data-grupo="' + grupo + '"]').get();

            // Se propone conservar el que tiene más entradas
            var sugerido = filas.reduce(function (a, b) {
                return Number(b.dataset.registros) > Number(a.dataset.registros) ? b : a;
            });

            $('#nombre-juntar').text(sugerido.dataset.nombre);
            var $cuerpo = $('#filas-juntar').empty();
            filas.forEach(function (fila) {
                var d = fila.dataset;
                $('<tr style="cursor: pointer">').append(
                    $('<td class="text-center">').append($('<input type="radio" name="conservar">').val(d.id).prop('checked', fila === sugerido)
                        .attr({ 'aria-label': 'Conservar el ID ' + d.id, 'data-total': d.total })),
                    $('<td>').text(d.id),
                    $('<td>').text($(fila).find('.celda-objeto').text()),
                    $('<td class="text-right">').text(d.registros),
                    $('<td class="text-right">').text(Number(d.total).toLocaleString('en-US'))
                ).on('click', function () { $(this).find('input').prop('checked', true); pintarResultado(); }).appendTo($cuerpo);
            });

            pintarResultado();
            $('#modalJuntar').modal({ backdrop: 'static', keyboard: false });
        }

        function pintarResultado() {
            var total = 0;
            $('#filas-juntar input').each(function () { total += Number(this.dataset.total); });
            $('#resultado-juntar').text('Quedará solo el ID ' + $('#filas-juntar input:checked').val() + ', con cantidad ' + total.toLocaleString('en-US') + '.');
        }

        function juntar() {
            var datos = {
                conservar: $('#filas-juntar input:checked').val(),
                quitar: $('#filas-juntar input:not(:checked)').map(function () { return this.value; }).get()
            };

            openLoading();
            axios.post(urlAdmin + '/admin/inventario/juntar', datos)
                .then(function (response) {
                    closeLoading();
                    var r = response.data;
                    if (r.success === 1) toastr.success('Materiales juntados correctamente');
                    else toastr.error(r.msg || 'Error al juntar');
                    $('#modalJuntar').modal('hide');
                    recargar();
                })
                .catch(function () { closeLoading(); toastr.error('Error al juntar'); });
        }

        // ── Listado ───────────────────────────────────────────────
        // Después de un cambio: misma búsqueda, orden y página
        function recargar() {
            if (!$.fn.DataTable.isDataTable('#tabla')) { cargarTabla(); return; }
            var t = $('#tabla').DataTable();
            cargarTabla({ busqueda: t.search(), pagina: t.page(), largo: t.page.len(), orden: t.order() });
        }

        function cargarTabla(previo) {
            $('#tablaDatatable').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando materiales…</div>');

            $.get("{{ url('/admin/inventario/tabla/index') }}")
                .done(function (html) {
                    $('#tablaDatatable').html(html);
                    $('#total-materiales').text($('#tabla').data('total')); // al día después de registrar o borrar
                    pintarRepetidos();
                    iniciarTabla(previo);
                })
                .fail(function () {
                    $('#tablaDatatable').html('<div class="text-center text-muted py-5">No se pudo cargar el listado. Recargue la página.</div>');
                });
        }

        function iniciarTabla(previo) {
            var tabla = $('#tabla').DataTable({
                order: previo ? previo.orden : [[1, 'asc']],
                columnDefs: [{ targets: -1, orderable: false, searchable: false }],
                autoWidth: false,
                responsive: false,
                pageLength: previo ? previo.largo : 100,
                pagingType: 'full_numbers',
                lengthMenu: [[50, 100, 150, -1], [50, 100, 150, 'Todo']],
                language: {
                    sLengthMenu: 'Mostrar _MENU_ registros',
                    sZeroRecords: 'No se encontraron resultados',
                    sEmptyTable: 'Todavía no hay materiales registrados',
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

        function explicarBloqueo() {
            avisar('Material en uso', 'Este material ya tiene entradas registradas, por eso no se puede editar ni borrar.');
        }

        // ── Nuevo / editar ────────────────────────────────────────
        function abrirModal(titulo, icono, d) {
            $('#titulo-material').html('<i class="fas ' + icono + ' mr-2"></i>' + titulo);
            $('#id-material').val(d.id || '');
            $('#nombre-material').val(d.nombre || '');
            $('#marca-material').val(d.marca || '');
            $('#select-unidad').val(d.unidad || '').trigger('change');
            $('#select-objeto').val(d.objeto || '').trigger('change');
            contarCaracteres();
            $('#modalMaterial').modal({ backdrop: 'static', keyboard: false });
        }

        function modalAgregar() { abrirModal('Nuevo Material', 'fa-plus', {}); }

        function modalEditar(boton) { abrirModal('Editar Material', 'fa-edit', boton.dataset); }

        function contarCaracteres() {
            $('#contador-nombre').text($('#nombre-material').val().length + '/300');
        }

        function guardar() {
            var id = $('#id-material').val();
            var datos = {
                nombre: $('#nombre-material').val().trim(),
                codigo: $('#marca-material').val().trim(),
                unidad: $('#select-unidad').val(),
                id_objespecifico: $('#select-objeto').val()
            };

            if (!datos.nombre) { toastr.error('Nombre es requerido'); return; }
            if (!datos.unidad) { toastr.error('Unidad de medida es requerida'); return; }
            if (!datos.id_objespecifico) { toastr.error('Objeto específico es requerido'); return; }
            if (id) datos.id = id;

            openLoading();
            axios.post(urlAdmin + '/admin/inventario/' + (id ? 'editar' : 'nuevo'), datos)
                .then(function (response) {
                    closeLoading();
                    var r = response.data;
                    if (r.success === 1) {
                        toastr.success(id ? 'Actualizado correctamente' : 'Registrado correctamente');
                        $('#modalMaterial').modal('hide');
                        recargar();
                        return;
                    }
                    toastr.error(r.msg || 'Error al guardar');
                    if (r.success === 2 || r.success === 3) { $('#modalMaterial').modal('hide'); recargar(); }
                })
                .catch(function () { closeLoading(); toastr.error('Error al guardar'); });
        }

        // ── Borrar ────────────────────────────────────────────────
        function borrar(boton) {
            var d = boton.dataset;
            Swal.fire({
                title: '¿Borrar material?',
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
                axios.post(urlAdmin + '/admin/inventario/borrar', { id: d.id })
                    .then(function (response) {
                        closeLoading();
                        var r = response.data;
                        if (r.success === 1) toastr.success('Borrado correctamente');
                        else if (r.success === 3) avisar('No se puede borrar', r.msg);
                        else toastr.error(r.msg || 'Error al borrar');
                        recargar();
                    })
                    .catch(function () { closeLoading(); toastr.error('Error al borrar'); });
            });
        }
    </script>
@endsection
