@extends('adminlte::page')

@section('title', 'Reservas Pendientes')

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Reservas pendientes</h1>
        <p class="text-muted mb-0">Elija el destino de cada reserva: transferirla a un proyecto vigente o quitarla de reservas.</p>
    </div>
@stop

@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        /* Los nombres de proyecto son largos: lista más ancha que la columna, alineada a su derecha */
        @media (min-width: 992px) {
            .select2-container--open .select2-dropdown.lista-proyectos { width: 620px !important; left: auto; right: 0; }
        }
    </style>
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                {{-- Datos del despacho: se aplican a todo lo que se procese --}}
                <div class="card tarjeta-admin tarjeta-azul">
                    <div class="card-header">
                        <h3 class="card-title mb-0"><i class="fas fa-calendar-check mr-2"></i>Datos del despacho</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 form-group mb-md-0">
                                <label for="fecha-despacho"><i class="fas fa-calendar-alt mr-1"></i>Fecha de despacho</label>
                                <input type="date" class="form-control" id="fecha-despacho">
                            </div>
                            <div class="col-md-9 form-group mb-0">
                                <label for="descripcion-despacho"><i class="fas fa-align-left mr-1"></i>Descripción <span class="font-weight-normal">(opcional)</span></label>
                                <input type="text" class="form-control" id="descripcion-despacho" maxlength="800" autocomplete="off"
                                       placeholder="Descripción general del despacho…">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card tarjeta-admin tarjeta-azul">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-lock mr-2"></i>Reservas pendientes de despacho
                            <span class="badge badge-pill conteo-reservas ml-1" id="contador-reservas"></span>
                        </h3>
                        <input type="search" class="form-control form-control-sm ml-auto" id="buscar" style="max-width: 280px"
                               placeholder="Buscar proyecto o material" aria-label="Buscar proyecto o material" autocomplete="off">
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered tabla-admin tabla-reservas mb-0" id="tablaReservas">
                                <thead>
                                <tr>
                                    <th style="width: 48px" class="text-center">
                                        <input type="checkbox" id="chkTodos" title="Seleccionar todas" aria-label="Seleccionar todas">
                                    </th>
                                    <th>Material</th>
                                    <th style="width: 90px" class="text-right">Cantidad</th>
                                    <th style="width: 110px" class="text-right">Monto</th>
                                    <th style="width: 110px">Reservada</th>
                                    <th style="width: 20%">Motivo</th>
                                    <th style="width: 250px">Destino</th>
                                </tr>
                                </thead>
                                <tbody id="tbodyReservas">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i>Cargando reservas...
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Barra fija: qué se va a procesar --}}
                    <div class="barra-seleccion">
                        <div>
                            <strong id="resumen-seleccion">Ninguna reserva seleccionada</strong>
                            <small class="text-muted d-block">
                                La casilla del proyecto agrupa todo en una sola salida. Las casillas individuales generan una salida por cada reserva.
                            </small>
                        </div>
                        <button type="button" class="btn btn-primary" id="btn-procesar" onclick="preguntaDespachar()" disabled>
                            <i class="fas fa-paper-plane mr-1"></i> Procesar seleccionadas
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Modal: confirmación y datos del acta --}}
        <div class="modal fade" id="modalActa" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-paper-plane mr-2" id="icono-modal"></i><span id="titulo-modal"></span></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cancelar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p id="resumen-modal"></p>

                        <div class="solo-despacho">
                            <h5 class="titulo-seccion">Datos del acta <small class="text-muted">GEAD-002-ACTA</small></h5>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="acta-departamento">Unidad solicitante <span class="text-danger">*</span></label>
                                    <select class="form-control" id="acta-departamento" style="width: 100%">
                                        <option value="">— Seleccionar —</option>
                                        @foreach($departamentos as $d)
                                            <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="acta-tipo-destino">Tipo de destino o uso</label>
                                    <input type="text" class="form-control" id="acta-tipo-destino" autocomplete="off"
                                           placeholder="Ej: Transferencia a proyecto activo">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="acta-numero">No. de acta de recepción</label>
                                    <input type="text" class="form-control" id="acta-numero" autocomplete="off" placeholder="Ej: 001-2025">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="acta-referencia">Referencia de la solicitud</label>
                                    <input type="text" class="form-control" id="acta-referencia" autocomplete="off" placeholder="Ej: GEAD-002-FORM No. 001">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="acta-nombre-solicitante">Nombre del solicitante</label>
                                    <input type="text" class="form-control" id="acta-nombre-solicitante" autocomplete="off">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="acta-cargo-solicitante">Cargo del solicitante</label>
                                    <input type="text" class="form-control" id="acta-cargo-solicitante" autocomplete="off">
                                </div>
                                <div class="col-12 form-group">
                                    <label for="acta-observaciones">Observaciones</label>
                                    <textarea class="form-control" id="acta-observaciones" rows="2" autocomplete="off"></textarea>
                                </div>
                            </div>

                            <h5 class="titulo-seccion">Firmas</h5>

                            <div class="form-group">
                                <label for="nombrefirma-d1">Entregado por</label>
                                <input type="text" class="form-control" id="nombrefirma-d1" autocomplete="off"
                                       value="{{ \App\Support\Firmas::textos('acta')[0] }}">
                            </div>
                            <div class="form-group mb-0">
                                <label for="nombrefirma-d2">Recibido por</label>
                                <input type="text" class="form-control" id="nombrefirma-d2" autocomplete="off"
                                       value="{{ \App\Support\Firmas::textos('acta')[1] }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <div>
                            <button type="button" class="btn btn-outline-secondary mr-2 solo-despacho" onclick="actaGenerarPDF()">
                                <i class="fas fa-file-pdf mr-1"></i> Ver acta en PDF
                            </button>
                            <button type="button" class="btn btn-primary" id="btn-guardar" onclick="ejecutarDespacho()"></button>
                        </div>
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
        const proyectosActivos = @json($proyectosActivos);
        let reservas = {};       // reservas pendientes por id
        let soloQuitar = false;  // la selección solo quita reservas, sin salidas
        let guardando = false;

        const OPCIONES_DESTINO =
            '<option value="">— Elegir destino —</option>' +
            '<option value="proyecto">Transferir a proyecto</option>' +
            '<option value="liberar">Quitar de reservas (cancelar)</option>';
        const OPCIONES_PROYECTO = '<option value="">— Elegir proyecto —</option>' +
            proyectosActivos.map(function (p) { return '<option value="' + p.id + '">' + escapar(p.nombre) + '</option>'; }).join('');

        $(document).ready(function () {
            $('#fecha-despacho').val(hoy());

            $('#acta-departamento').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#modalActa'),
                language: { noResults: function () { return 'No encontrado'; } }
            });

            // Escribir directamente al abrir un select con buscador
            $(document).on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });

            $('#buscar').on('input', buscar);
            $('#chkTodos').on('change', function () {
                // Solo los proyectos visibles, por si hay una búsqueda activa
                $('.chk-grupo:visible').prop('checked', this.checked).trigger('change');
            });

            $('#tbodyReservas')
                .on('click', '.btn-plegar', function () {
                    var plegado = $(this).find('i').toggleClass('fa-chevron-down fa-chevron-right').hasClass('fa-chevron-right');
                    $(this).attr('aria-expanded', !plegado).closest('tr').toggleClass('plegado', plegado);
                    filas(gidDe(this)).toggle(!plegado);
                })
                .on('change', '.chk-grupo', function () {
                    filas(gidDe(this)).find('.chk-reserva').prop('checked', this.checked);
                    actualizar();
                })
                .on('change', '.chk-reserva', function () {
                    // Si falta una reserva ya no es el grupo completo
                    if (!this.checked) cabecera(gidDe(this)).find('.chk-grupo').prop('checked', false);
                    actualizar();
                })
                .on('change', '.select-tipo', function () {
                    var fila = $(this).closest('tr');
                    cambiarDestino(fila, this.value, cabecera(gidDe(this)).find('.grupo-proyecto').val());
                    if (this.value) fila.find('.chk-reserva').prop('checked', true);
                    actualizar();
                })
                .on('change', '.select-proyecto', function () {
                    $(this).removeClass('is-invalid');
                    actualizar();
                })
                .on('change', '.grupo-tipo', function () {
                    var gid = gidDe(this), tipo = this.value;
                    ponerProyecto(cabecera(gid).find('.grupo-proyecto'), tipo === 'proyecto', '');
                    filas(gid).each(function () { cambiarDestino($(this), tipo, ''); });
                    if (tipo) {
                        filas(gid).find('.chk-reserva').prop('checked', true);
                        cabecera(gid).find('.chk-grupo').prop('checked', true);
                    }
                    actualizar();
                })
                .on('change', '.grupo-proyecto', function () {
                    var proyecto = this.value;
                    if (!proyecto) return;
                    filas(gidDe(this)).each(function () {
                        if ($(this).find('.select-tipo').val() === 'proyecto') cambiarDestino($(this), 'proyecto', proyecto);
                    });
                    actualizar();
                });

            cargarReservas();
        });

        // ── Utilidades ────────────────────────────────────────────
        function escapar(texto) {
            return $('<div>').text(texto === null || texto === undefined ? '' : texto).html().replace(/"/g, '&quot;');
        }

        // Fecha local (toJSON usa UTC y por la noche daría el día siguiente)
        function hoy() {
            var f = new Date();
            return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
        }

        // Sin pasar por Date, que la mostraría un día antes
        function fechaCorta(fecha) {
            return fecha ? fecha.slice(0, 10).split('-').reverse().join('/') : '—';
        }

        function monto(r) { return parseFloat(r.precio || 0) * parseFloat(r.cantidad || 0); }

        function dinero(valor) {
            return '$' + valor.toLocaleString('es-SV', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function plural(n, uno, varios) { return n + ' ' + (n === 1 ? uno : varios); }

        function gidDe(el) { return $(el).closest('tr').data('grupo'); }
        function cabecera(gid) { return $('.grupo-header[data-grupo="' + gid + '"]'); }
        function filas(gid) { return $('.fila-reserva[data-grupo="' + gid + '"]'); }

        // ── Lista ─────────────────────────────────────────────────
        function cargarReservas() {
            axios.post(urlAdmin + '/admin/reservas/listar')
                .then(function (response) {
                    if (response.data.success !== 1) throw new Error();
                    renderTabla(response.data.reservas.filter(function (r) { return Number(r.despachado) === 0; }));
                })
                .catch(function () {
                    mensajeTabla('<span class="text-danger">No se pudieron cargar las reservas. Recargue la página.</span>');
                });
        }

        function mensajeTabla(html) {
            $('#tbodyReservas').html('<tr><td colspan="7" class="text-center text-muted py-5">' + html + '</td></tr>');
        }

        function renderTabla(lista) {
            reservas = {};
            $('#contador-reservas').text(lista.length);
            $('#chkTodos').prop({ checked: false, disabled: !lista.length });

            if (!lista.length) {
                mensajeTabla('<i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>No hay reservas pendientes');
                return actualizar();
            }

            // Agrupar por proyecto de origen, en el orden en que llegan
            var grupos = new Map();
            lista.forEach(function (r) {
                reservas[r.id] = r;
                var clave = r.nombre_proyecto_origen || 'Sin proyecto';
                if (!grupos.has(clave)) grupos.set(clave, []);
                grupos.get(clave).push(r);
            });

            var html = '', n = 0;
            grupos.forEach(function (items, proyecto) {
                var gid = 'grupo-' + (++n);
                var total = items.reduce(function (s, r) { return s + monto(r); }, 0);

                html += '<tr class="grupo-header" data-grupo="' + gid + '">' +
                    '<td class="text-center"><input type="checkbox" class="chk-grupo" title="Seleccionar todo el proyecto" aria-label="Seleccionar todo el proyecto"></td>' +
                    '<td colspan="5"><div class="d-flex align-items-start">' +
                    '<button type="button" class="btn-plegar" aria-expanded="true" title="Mostrar u ocultar"><i class="fas fa-chevron-down"></i></button>' +
                    '<div><span class="grupo-nombre">' + escapar(proyecto) + '</span>' +
                    '<small class="d-block text-muted">' + plural(items.length, 'reserva', 'reservas') + ' · ' + dinero(total) +
                    ' <span class="grupo-resultado"></span></small></div></div></td>' +
                    '<td><select class="form-control form-control-sm grupo-tipo" aria-label="Destino para todo el proyecto">' +
                    OPCIONES_DESTINO.replace('— Elegir destino —', '— Aplicar a todas —') + '</select>' +
                    '<select class="form-control form-control-sm grupo-proyecto mt-1" style="display:none" aria-label="Proyecto de destino para todas">' +
                    OPCIONES_PROYECTO + '</select></td></tr>';

                items.forEach(function (r) {
                    html += '<tr class="fila-reserva" data-id="' + r.id + '" data-grupo="' + gid + '">' +
                        '<td class="text-center"><input type="checkbox" class="chk-reserva" aria-label="Seleccionar reserva"></td>' +
                        '<td>' + escapar(r.nombre_material || '—') + '</td>' +
                        '<td class="text-right font-weight-bold">' + escapar(r.cantidad) + '</td>' +
                        '<td class="text-right">' + dinero(monto(r)) + '</td>' +
                        '<td>' + fechaCorta(r.fecha_reserva) + '</td>' +
                        '<td class="celda-motivo">' + escapar(r.descripcion || '—') + '</td>' +
                        '<td><select class="form-control form-control-sm select-tipo" aria-label="Destino">' + OPCIONES_DESTINO + '</select>' +
                        '<select class="form-control form-control-sm select-proyecto mt-1" style="display:none" aria-label="Proyecto de destino">' +
                        OPCIONES_PROYECTO + '</select></td></tr>';
                });
            });

            $('#tbodyReservas').html(html);
            actualizar();
        }

        // Muestra el proyecto completo si coincide su nombre o alguno de sus materiales
        function buscar() {
            var limpiar = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
            var texto = limpiar($('#buscar').val().trim());
            var visibles = 0;

            $('.grupo-header').each(function () {
                var gid = $(this).data('grupo');
                var contenido = $(this).find('.grupo-nombre').text();
                filas(gid).each(function () {
                    var r = reservas[$(this).data('id')];
                    contenido += ' ' + (r.nombre_material || '') + ' ' + (r.descripcion || '');
                });
                var coincide = limpiar(contenido).indexOf(texto) !== -1;
                if (coincide) visibles++;
                $(this).toggle(coincide);
                filas(gid).toggle(coincide && !$(this).hasClass('plegado'));
            });

            $('#sin-resultados').remove();
            if (!visibles && $('.grupo-header').length) {
                $('#tbodyReservas').append('<tr id="sin-resultados"><td colspan="7" class="text-center text-muted py-4">No se encontraron reservas</td></tr>');
            }
        }

        // ── Destinos y selección ──────────────────────────────────
        // Muestra u oculta el select de proyecto; el buscador se crea la primera vez que se muestra
        function ponerProyecto(select, mostrar, proyecto) {
            if (mostrar && !select.hasClass('select2-hidden-accessible')) {
                select.show().select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    selectionCssClass: 'select2--small',
                    dropdownCssClass: 'lista-proyectos',
                    language: { noResults: function () { return 'Proyecto no encontrado'; } }
                });
                select.next('.select2-container').addClass('mt-1');
            }
            // change.select2 solo refresca el texto visible, sin disparar los eventos de la tabla
            select.val(mostrar ? (proyecto || '') : '').trigger('change.select2');
            select.next('.select2-container').toggle(mostrar);
        }

        function cambiarDestino(fila, tipo, proyecto) {
            fila.find('.select-tipo').val(tipo).removeClass('is-invalid');
            ponerProyecto(fila.find('.select-proyecto').removeClass('is-invalid'), tipo === 'proyecto', proyecto);
            fila.toggleClass('fila-quitar', tipo === 'liberar');
        }

        // Un elemento por proyecto de origen con las reservas marcadas
        function armarPayload() {
            var despachos = [];

            $('.grupo-header').each(function () {
                var gid = $(this).data('grupo');
                var items = filas(gid).has('.chk-reserva:checked').map(function () {
                    var tipo = $(this).find('.select-tipo').val();
                    return {
                        idReserva: $(this).data('id'),
                        tipoDestino: tipo,
                        idDestino: tipo === 'proyecto' ? $(this).find('.select-proyecto').val() : null
                    };
                }).get();
                if (!items.length) return;

                var destinos = new Set(items.map(function (i) { return i.tipoDestino + '|' + (i.idDestino || ''); }));
                despachos.push({
                    esGrupo: $(this).find('.chk-grupo').prop('checked') && items.length === filas(gid).length && destinos.size === 1,
                    gid: gid,
                    items: items
                });
            });

            return despachos;
        }

        // Cuántas salidas y cuántas cancelaciones generará una lista de despachos
        function contar(despachos) {
            var c = { salidas: 0, transferir: 0, quitar: 0, pendientes: 0 };
            despachos.forEach(function (d) {
                var t = d.items.filter(function (i) { return i.tipoDestino === 'proyecto'; }).length;
                c.transferir += t;
                c.salidas += d.esGrupo && t ? 1 : t;
                c.quitar += d.items.filter(function (i) { return i.tipoDestino === 'liberar'; }).length;
                c.pendientes += d.items.filter(function (i) { return !i.tipoDestino || (i.tipoDestino === 'proyecto' && !i.idDestino); }).length;
            });
            return c;
        }

        function actualizar() {
            var despachos = armarPayload();

            $('.grupo-resultado').text('');
            despachos.forEach(function (d) {
                var c = contar([d]), partes = [];
                if (c.salidas) partes.push(d.esGrupo ? '1 salida agrupada' : plural(c.salidas, 'salida', 'salidas separadas'));
                if (c.quitar) partes.push('se ' + (c.quitar === 1 ? 'quita 1' : 'quitan ' + c.quitar));
                cabecera(d.gid).find('.grupo-resultado').text(partes.length ? '· ' + partes.join(', ') : '');
            });

            $('.fila-reserva').each(function () {
                $(this).toggleClass('seleccionada', $(this).find('.chk-reserva').prop('checked'));
            });

            var ids = $('.fila-reserva.seleccionada').map(function () { return $(this).data('id'); }).get();
            var total = ids.reduce(function (s, id) { return s + monto(reservas[id]); }, 0);
            $('#resumen-seleccion').text(ids.length
                ? plural(ids.length, 'reserva seleccionada', 'reservas seleccionadas') + ' · ' + dinero(total)
                : 'Ninguna reserva seleccionada');
            $('#btn-procesar').prop('disabled', !ids.length);
        }

        // ── Procesar ──────────────────────────────────────────────
        function textoGuardar() {
            return soloQuitar
                ? '<i class="fas fa-times mr-1"></i> Quitar reservas'
                : '<i class="fas fa-save mr-1"></i> Guardar despacho';
        }

        function preguntaDespachar() {
            var c = contar(armarPayload());

            if (c.pendientes) {
                $('.fila-reserva.seleccionada').each(function () {
                    var tipo = $(this).find('.select-tipo'), proyecto = $(this).find('.select-proyecto');
                    tipo.toggleClass('is-invalid', !tipo.val());
                    proyecto.toggleClass('is-invalid', tipo.val() === 'proyecto' && !proyecto.val());
                });
                // Mostrar la primera que falta, aunque esté plegada u oculta por la búsqueda
                $('#buscar').val('');
                buscar();
                var falta = $('.fila-reserva .is-invalid').first();
                var grupo = cabecera(gidDe(falta));
                if (grupo.hasClass('plegado')) grupo.find('.btn-plegar').click();
                falta[0].scrollIntoView({ block: 'center' });
                return toastr.error('Falta elegir el destino de ' + plural(c.pendientes, 'reserva seleccionada', 'reservas seleccionadas'));
            }

            if (!$('#fecha-despacho').val()) {
                $('#fecha-despacho').focus();
                return toastr.error('Fecha es requerida');
            }

            soloQuitar = !c.transferir;
            var partes = ['Fecha: ' + fechaCorta($('#fecha-despacho').val()) + '.'];
            if (c.transferir) partes.push(plural(c.transferir, 'reserva se transferirá', 'reservas se transferirán') + ' en ' + plural(c.salidas, 'salida', 'salidas') + '.');
            if (c.quitar) partes.push(plural(c.quitar, 'reserva se quitará', 'reservas se quitarán') + ' sin generar salida; el material volverá a estar disponible.');

            $('#titulo-modal').text(soloQuitar ? 'Quitar de reservas' : 'Despachar reservas');
            $('#icono-modal').toggleClass('fa-paper-plane', !soloQuitar).toggleClass('fa-times-circle', soloQuitar);
            $('#resumen-modal').text(partes.join(' '));
            $('.solo-despacho').toggle(!soloQuitar);
            $('#btn-guardar').toggleClass('btn-danger', soloQuitar).toggleClass('btn-primary', !soloQuitar).html(textoGuardar());
            $('#modalActa').modal('show');
        }

        function validarModal() {
            if (!soloQuitar && !$('#acta-departamento').val()) { toastr.error('La unidad solicitante es requerida'); return false; }
            return true;
        }

        function valor(id) { return $('#' + id).val().trim(); }

        // Acta en PDF sin guardar el despacho
        function actaGenerarPDF() {
            if (!validarModal()) return;

            var materiales = $('.fila-reserva.seleccionada').filter(function () {
                return $(this).find('.select-tipo').val() === 'proyecto';
            }).map(function () {
                var r = reservas[$(this).data('id')];
                return { nombre: r.nombre_material || '—', cantidad: r.cantidad, id_entrada_detalle: r.id_entrada_detalle || null };
            }).get();

            var datos = {
                _token: "{{ csrf_token() }}",
                nombre_origen: 'DESPACHO DE RESERVAS',
                fecha: $('#fecha-despacho').val(),
                numero: valor('acta-numero'),
                referencia: valor('acta-referencia'),
                depto: $('#acta-departamento option:selected').text(),
                nombre: valor('acta-nombre-solicitante'),
                cargo: valor('acta-cargo-solicitante'),
                observaciones: valor('acta-observaciones'),
                tipodestino: valor('acta-tipo-destino'),
                nombrefirma1: valor('nombrefirma-d1'),
                nombrefirma2: valor('nombrefirma-d2'),
                materiales: JSON.stringify(materiales)
            };

            var form = $('<form>', { method: 'POST', action: "{{ url('admin/reporte/acta/preview/reserva') }}", target: '_blank' });
            $.each(datos, function (nombre, dato) { form.append($('<input>', { type: 'hidden', name: nombre, value: dato })); });
            form.appendTo('body').trigger('submit').remove();
        }

        function ejecutarDespacho() {
            if (guardando || !validarModal()) return;

            var datos = {
                fecha: $('#fecha-despacho').val(),
                descripcion: soloQuitar ? '' : valor('descripcion-despacho'),
                despachos: JSON.stringify(armarPayload())
            };
            if (!soloQuitar) {
                $.extend(datos, {
                    acta_numero: valor('acta-numero'),
                    acta_referencia: valor('acta-referencia'),
                    acta_id_departamento: $('#acta-departamento').val(),
                    acta_nombre_solic: valor('acta-nombre-solicitante'),
                    acta_cargo_solic: valor('acta-cargo-solicitante'),
                    acta_observaciones: valor('acta-observaciones'),
                    acta_tipo_destino: valor('acta-tipo-destino'),
                    firma_1: valor('nombrefirma-d1'),
                    firma_2: valor('nombrefirma-d2')
                });
            }

            var formData = new FormData();
            $.each(datos, function (nombre, dato) { formData.append(nombre, dato); });

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post(urlAdmin + '/admin/reservas/despachar', formData)
                .then(function (response) {
                    var r = response.data;
                    if (r.success === 10) {
                        $('#modalActa').modal('hide');
                        Swal.fire({
                            title: soloQuitar ? 'Reservas quitadas' : 'Despacho guardado',
                            text: 'Las reservas seleccionadas se procesaron correctamente.',
                            type: 'success',
                            allowOutsideClick: false,
                            confirmButtonColor: '#007bff',
                            confirmButtonText: 'Aceptar'
                        }).then(function () { location.reload(); });
                    } else if (r.success === 6) {
                        // La fecha está en la página: cerrar el modal para poder corregirla
                        $('#modalActa').modal('hide');
                        Swal.fire({
                            title: 'Fecha no válida',
                            text: 'La fecha no puede ser anterior al cierre del proyecto de origen (' + r.fecha_cierre + ').',
                            type: 'warning',
                            confirmButtonColor: '#007bff',
                            confirmButtonText: 'Aceptar'
                        }).then(function () { $('#fecha-despacho').focus(); });
                    } else {
                        toastr.error(r.msg || 'No se pudo procesar');
                    }
                })
                .catch(function () {
                    toastr.error('No se pudo procesar');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html(textoGuardar());
                });
        }
    </script>
@endsection
