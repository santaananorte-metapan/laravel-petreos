@extends('adminlte::page')

@section('title', 'Registro de Salidas')

@section('content_header')
    <h1>Registro de Salidas</h1>
@stop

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
        *:focus { outline: none; }

        .seccion-header {
            background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%);
            border-radius: 10px 10px 0 0;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .seccion-header h3 {
            color: #fff; font-size: 14px; font-weight: 700;
            letter-spacing: .05em; text-transform: uppercase; margin: 0;
        }
        .seccion-header .contador {
            background: rgba(255,255,255,.2); color: #fff; border-radius: 20px;
            padding: 2px 12px; font-size: 12px; font-weight: 700;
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

        /* ── Tablas ── */
        #matriz { min-width: 760px; }
        #matrizM { min-width: 620px; }
        #tabla-existencias { min-width: 520px; }
        #matriz thead th, #matrizM thead th, #tabla-existencias thead th {
            background: #2f6bc9; color: #fff; font-size: 11px; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase;
            border-color: #2f6bc9; padding: 10px 12px; white-space: nowrap;
        }
        #matriz tbody td, #matrizM tbody td, #tabla-existencias tbody td { vertical-align: middle; font-size: 14px; padding: 9px 12px; }
        #matriz tbody td.celda-material { font-weight: 600; overflow-wrap: anywhere; }

        /* ── Resultados del buscador ── */
        .buscador-material { position: relative; }
        .droplista { display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 9; }
        .droplista .dropdown-menu {
            position: static !important; float: none; width: 100% !important; max-height: 260px !important;
            overflow-y: auto; margin: 2px 0 0; padding: 4px 0; box-shadow: 0 6px 18px rgba(16,24,40,.15);
        }
        .droplista hr { display: none; }
        .droplista li { padding: 7px 12px; cursor: pointer; font-size: 14px; }
        .droplista li:hover { background: #eaf0fb; }
        .droplista .sin-resultados { padding: 10px 12px; color: #6c757d; }
    </style>

    <div id="divcontenedor">

        {{-- ══ Información de la salida ══ --}}
        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-info-circle mr-2"></i>Información de salida</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="fecha"><i class="fas fa-calendar-alt mr-1"></i>Fecha <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="n_talonario"><i class="fas fa-hashtag mr-1"></i>N. Talonario <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="n_talonario" placeholder="Ej: 001">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="field-label" for="nombre_recibe"><i class="fas fa-user mr-1"></i>Maestro Obra <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="nombre_recibe" placeholder="Nombre de quien recibe…">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="codigo"><i class="fas fa-barcode mr-1"></i>Código <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="codigo" placeholder="Ej: COD-001">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="no_equipo"><i class="fas fa-truck mr-1"></i>No. Equipo <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="no_equipo" placeholder="Ej: EQ-042">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="field-label" for="motorista"><i class="fas fa-id-badge mr-1"></i>Motorista <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="motorista" placeholder="Nombre del motorista…">
                            </div>
                            <div class="col-12 form-group">
                                <label class="field-label" for="descripcion"><i class="fas fa-align-left mr-1"></i>Descripción <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="800" id="descripcion" placeholder="Descripción de la salida…">
                            </div>
                            <div class="col-12 form-group mb-0">
                                <label class="field-label" for="select-proyecto"><i class="fas fa-map-marker-alt mr-1"></i>Proyecto <span class="text-danger">*</span></label>
                                <select class="form-control" id="select-proyecto" style="width: 100%">
                                    <option value="" selected disabled>Seleccionar Proyecto</option>
                                    @foreach($arrayProyectos as $sel)
                                        <option value="{{ $sel->id }}">{{ $sel->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ Detalle ══ --}}
        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-list mr-2"></i>Detalle de salida <span class="contador ml-2" id="contador-filas"></span></h3>
                        <div class="text-right">
                            <button type="button" id="btn-existencias" onclick="verExistencias()" class="btn btn-outline-light btn-sm mr-1">
                                <i class="fas fa-boxes mr-1"></i> Ver Existencias
                            </button>
                            <button type="button" id="botonaddmaterial" onclick="abrirModal()" class="btn btn-light btn-sm">
                                <i class="fas fa-plus mr-1"></i> Agregar Material
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="matriz">
                                <thead>
                                <tr>
                                    <th style="width: 50px" class="text-center">#</th>
                                    <th>Material</th>
                                    <th style="width: 110px">U/M</th>
                                    <th style="width: 18%">Detalle</th>
                                    <th style="width: 130px">Fecha Ingreso</th>
                                    <th style="width: 110px" class="text-right">Salida</th>
                                    <th style="width: 90px" class="text-center">Opciones</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-body text-right">
                        <button type="button" class="btn btn-outline-secondary mr-2" id="btn-pdf" onclick="generarPdfTalonario()">
                            <i class="fas fa-file-pdf mr-1"></i> Generar PDF
                        </button>
                        <button type="button" class="btn btn-success" id="btn-guardar" onclick="preguntaGuardar()">
                            <i class="fas fa-save mr-1"></i> Guardar Salida
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ Modal: existencias del proyecto ══ --}}
        <div class="modal fade" id="modalExistencias">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header" style="background: #2156af">
                        <h4 class="modal-title" style="color: #fff"><i class="fas fa-boxes mr-2"></i>Existencias del Proyecto</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar" style="color: #fff">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="font-weight-bold mb-2" id="existencias-proyecto"></p>
                        <input type="text" class="form-control mb-2" id="filtro-existencias" autocomplete="off"
                               placeholder="Filtrar por nombre…" aria-label="Filtrar por nombre">
                        <p class="text-muted small mb-2" id="existencias-resumen"></p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0" id="tabla-existencias">
                                <thead>
                                <tr>
                                    <th>Material</th>
                                    <th style="width: 110px">U/M</th>
                                    <th style="width: 110px" class="text-right">Disponible</th>
                                    <th style="width: 100px" class="text-center">Opciones</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ══ Modal: buscar material y elegir cantidades ══ --}}
        <div class="modal fade" id="modalRepuesto" data-backdrop="static">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header" style="background: #2156af">
                        <h4 class="modal-title" style="color: #fff"><i class="fas fa-box-open mr-2"></i>Agregar Material</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar" style="color: #fff">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formulario-repuesto" onsubmit="event.preventDefault(); agregarAlDetalle();">
                        <div class="modal-body">
                            <div class="form-group">
                                <label class="field-label" for="inputBuscador">Material <small>(solo los disponibles en el proyecto)</small></label>
                                <div class="buscador-material">
                                    <input id="inputBuscador" type="text" class="form-control" autocomplete="off" maxlength="300"
                                           placeholder="Escriba el nombre y elija de la lista…">
                                    <div class="droplista"></div>
                                </div>
                            </div>

                            <div id="bloque-lotes" style="display: none">
                                <p class="mb-2"><strong id="info-material"></strong> <span class="text-muted" id="info-medida"></span></p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm mb-0" id="matrizM">
                                        <thead>
                                        <tr>
                                            <th>Fecha Ingreso</th>
                                            <th>Detalle</th>
                                            <th class="text-right">Valor</th>
                                            <th class="text-right">Disponible</th>
                                            <th style="width: 140px">Cant. Salida</th>
                                        </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <div id="aviso-lotes" class="text-center text-muted py-4"></div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-primary" id="btn-agregar" formnovalidate><i class="fas fa-plus mr-1"></i> Agregar</button>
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
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        var AYUDA_LOTES = 'Busque un material para ver sus ingresos disponibles.';

        var filas = [];             // salidas agregadas: { idLote, nombre, medida, detalle, fecha, cantidad }
        var lotes = [];             // ingresos del material elegido en la ventana
        var material = null;        // { nombre, medida } del material elegido
        var proyectoActual = null;
        var existencias = [];       // materiales con existencias del proyecto: { id, nombre, medida, disponible }
        var numeroExistencias = 0;
        var esperaBusqueda = null, numeroBusqueda = 0;

        $(function () {
            var hoy = new Date();
            // Fecha local (toJSON usa UTC y por la noche daría el día siguiente)
            $('#fecha').val(hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0'));

            $('#select-proyecto').select2({
                theme: 'bootstrap-5',
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            }).on('change', cambiarProyecto);

            $('#inputBuscador').on('input', buscarMaterial);
            $(document).on('click', function () { $('.droplista').hide(); });
            $('#modalRepuesto').on('shown.bs.modal', function () {
                document.querySelector(lotes.length ? '#matrizM input' : '#inputBuscador').focus();
            });
            $('#filtro-existencias').on('input', pintarExistencias);

            pintarTabla();
        });

        function escapar(texto) {
            return $('<div>').text(texto == null ? '' : texto).html();
        }

        function textoItems() {
            return filas.length + (filas.length === 1 ? ' ítem' : ' ítems');
        }

        // ── Proyecto ──────────────────────────────────────────────
        // El detalle es del proyecto elegido: al cambiarlo se vacía, avisando antes
        function cambiarProyecto() {
            var nuevo = $('#select-proyecto').val();
            if (nuevo === proyectoActual) return;

            if (!filas.length) { proyectoActual = nuevo; pintarTabla(); return; }

            Swal.fire({
                title: '¿Cambiar de proyecto?',
                text: 'Se quitarán los materiales agregados (' + textoItems() + ')',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#2156af',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, cambiar'
            }).then(function (result) {
                if (result.isConfirmed) {
                    proyectoActual = nuevo;
                    filas = [];
                    pintarTabla();
                } else {
                    $('#select-proyecto').val(proyectoActual).trigger('change.select2');
                }
            });
        }

        // ── Existencias del proyecto ──────────────────────────────
        function verExistencias() {
            if (!proyectoActual) { toastr.error('Seleccione un proyecto primero'); return; }

            var numero = ++numeroExistencias;
            existencias = [];
            $('#filtro-existencias').val('');
            $('#existencias-proyecto').text($('#select-proyecto option:selected').text());
            $('#existencias-resumen').text('');
            $('#tabla-existencias tbody').html('<tr><td colspan="4" class="text-center text-muted py-4">Cargando…</td></tr>');
            $('#modalExistencias').modal('show');

            axios.post(urlAdmin + '/admin/salida/existencias', { id_proyecto: proyectoActual })
                .then(function (response) {
                    if (numero !== numeroExistencias) return;
                    if (response.data.success !== 1) throw new Error();
                    existencias = response.data.materiales;
                    pintarExistencias();
                })
                .catch(function () {
                    if (numero !== numeroExistencias) return;
                    $('#modalExistencias').modal('hide');
                    toastr.error('Error al cargar las existencias');
                });
        }

        function pintarExistencias() {
            var filtro = $('#filtro-existencias').val().trim().toLowerCase();

            var visibles = existencias.filter(function (m) { return m.nombre.toLowerCase().includes(filtro); });

            $('#existencias-resumen').text(visibles.length + (visibles.length === 1 ? ' material' : ' materiales') + ' con existencias' +
                (filas.length ? '. Ya se descontó lo agregado al detalle.' : ''));

            $('#tabla-existencias tbody').html(visibles.map(function (m) {
                var libre = filas.reduce(function (resto, f) {
                    return f.idMaterial == m.id ? resto - f.cantidad : resto;
                }, Number(m.disponible));

                return '<tr>' +
                    '<td class="font-weight-bold" style="overflow-wrap: anywhere">' + escapar(m.nombre) + '</td>' +
                    '<td>' + escapar(m.medida) + '</td>' +
                    '<td class="text-right font-weight-bold">' + libre.toLocaleString('en-US') + '</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-primary btn-xs" onclick="agregarDesdeExistencias(' + Number(m.id) + ')"' +
                    (libre > 0 ? '' : ' disabled') + '><i class="fas fa-plus"></i> Agregar</button></td></tr>';
            }).join('') || '<tr><td colspan="4" class="text-center text-muted py-4">' +
                (existencias.length ? 'Ningún material coincide con el filtro.' : 'Este proyecto no tiene material disponible.') + '</td></tr>');
        }

        // Pasa a la ventana de agregar con el material ya elegido
        function agregarDesdeExistencias(id) {
            var m = existencias.find(function (x) { return x.id == id; });
            $('#modalExistencias').one('hidden.bs.modal', function () {
                abrirModal();
                cargarMaterial(m.id, m.nombre + (m.medida ? ' (' + m.medida + ')' : ''));
            }).modal('hide');
        }

        // ── Ventana de agregar ────────────────────────────────────
        function limpiarVentana() {
            clearTimeout(esperaBusqueda);
            numeroBusqueda++;
            $('#inputBuscador').val('');
            $('.droplista').hide().empty();
            mostrarLotes([], AYUDA_LOTES);
        }

        function abrirModal() {
            if (!proyectoActual) { toastr.error('Seleccione un proyecto primero'); return; }
            limpiarVentana();
            $('#modalRepuesto').modal('show');
        }

        function buscarMaterial() {
            clearTimeout(esperaBusqueda);
            var numero = ++numeroBusqueda;
            var texto = $('#inputBuscador').val().trim();
            mostrarLotes([], AYUDA_LOTES);

            if (!texto) { $('.droplista').hide().empty(); return; }

            esperaBusqueda = setTimeout(function () {
                axios.post(urlAdmin + '/admin/buscar/material/disponible', { query: texto, id_proyecto: proyectoActual }, { timeout: 10000 })
                    .then(function (response) {
                        if (numero !== numeroBusqueda) return; // ya hay una búsqueda más nueva
                        $('.droplista').html(response.data || '<div class="dropdown-menu d-block"><div class="sin-resultados">No hay materiales disponibles con ese nombre en el proyecto</div></div>').show();
                    })
                    .catch(function () {
                        if (numero === numeroBusqueda) toastr.error('No se pudo completar la búsqueda. Intente de nuevo.');
                    });
            }, 300);
        }

        // La llama cada resultado de la lista
        function modificarValor(elemento) {
            cargarMaterial(elemento.id, $(elemento).text().trim().replace(/ - Disponible: \S+$/, ''));
        }

        // Carga los ingresos del material que tienen existencias
        function cargarMaterial(id, texto) {
            clearTimeout(esperaBusqueda);
            var numero = ++numeroBusqueda;
            $('#inputBuscador').val(texto);
            $('.droplista').hide();
            mostrarLotes([], 'Cargando…');

            var formData = new FormData();
            formData.append('id', id);
            formData.append('id_proyecto', proyectoActual);

            axios.post(urlAdmin + '/admin/buscar/material/disponibilidad', formData)
                .then(function (response) {
                    if (numero !== numeroBusqueda) return;
                    if (response.data.success !== 1) { mostrarLotes([], AYUDA_LOTES); toastr.error('Error al cargar material'); return; }

                    material = { id: id, nombre: response.data.nombreMaterial, medida: response.data.nombreMedida };

                    // Descontar lo que ya está en el detalle
                    var disponibles = response.data.arrayIngreso.map(function (lote) {
                        var agregada = filas.find(function (f) { return f.idLote == lote.id; });
                        lote.libre = Number(lote.cantidadActual) - (agregada ? agregada.cantidad : 0);
                        return lote;
                    }).filter(function (lote) { return lote.libre > 0; });

                    mostrarLotes(disponibles, 'No queda más material disponible para agregar.');
                    if (disponibles.length) document.querySelector('#matrizM input').focus();
                })
                .catch(function () {
                    if (numero !== numeroBusqueda) return;
                    mostrarLotes([], AYUDA_LOTES);
                    toastr.error('Error al cargar material');
                });
        }

        function mostrarLotes(lista, aviso) {
            lotes = lista;
            $('#bloque-lotes').toggle(lista.length > 0);
            $('#aviso-lotes').toggle(!lista.length).text(aviso);
            $('#btn-agregar').prop('disabled', !lista.length);
            if (!lista.length) { $('#matrizM tbody').empty(); return; }

            $('#info-material').text(material.nombre);
            $('#info-medida').text(material.medida ? '(' + material.medida + ')' : '');
            $('#matrizM tbody').html(lista.map(function (lote) {
                return '<tr>' +
                    '<td>' + escapar(lote.fechaIngreso) + '</td>' +
                    '<td>' + (lote.codigo ? escapar(lote.codigo) : '<span class="text-muted">—</span>') + '</td>' +
                    '<td class="text-right">' + escapar(lote.precioFormat) + '</td>' +
                    '<td class="text-right font-weight-bold">' + lote.libre.toLocaleString('en-US') + '</td>' +
                    '<td><input type="number" class="form-control form-control-sm" min="1" step="1" max="' + lote.libre + '" ' +
                    'placeholder="0" aria-label="Cantidad de salida"></td></tr>';
            }).join(''));
        }

        // ── Agregar y quitar materiales ───────────────────────────
        function agregarAlDetalle() {
            if (!lotes.length) return;

            var nuevas = [], error = null;

            $('#matrizM tbody input').each(function (i) {
                $(this).removeClass('is-invalid');
                var valor = this.value.trim(), lote = lotes[i];
                if (valor === '' && !this.validity.badInput) return;

                var mensaje = null;
                if (!/^\d+$/.test(valor) || Number(valor) <= 0) mensaje = 'la cantidad debe ser un entero mayor que cero';
                else if (Number(valor) > lote.libre) mensaje = 'solo hay ' + lote.libre + ' disponibles';

                if (mensaje) {
                    $(this).addClass('is-invalid');
                    error = error || 'Fila #' + (i + 1) + ': ' + mensaje;
                    return;
                }
                nuevas.push({ lote: lote, cantidad: Number(valor) });
            });

            if (error) { toastr.error(error); return; }
            if (!nuevas.length) { toastr.error('Escriba al menos una cantidad de salida'); return; }

            nuevas.forEach(function (n) {
                var existente = filas.find(function (f) { return f.idLote == n.lote.id; });
                if (existente) { existente.cantidad += n.cantidad; return; }
                filas.push({
                    idLote: n.lote.id,
                    idMaterial: material.id,
                    nombre: material.nombre,
                    medida: material.medida,
                    detalle: n.lote.codigo,
                    fecha: n.lote.fechaIngreso,
                    cantidad: n.cantidad
                });
            });

            pintarTabla();
            toastr.success('Agregado al detalle');
            limpiarVentana();
            document.getElementById('inputBuscador').focus();
        }

        function borrarFila(indice) {
            filas.splice(indice, 1);
            pintarTabla();
        }

        function pintarTabla() {
            var html = filas.map(function (f, i) {
                return '<tr>' +
                    '<td class="text-center text-muted">' + (i + 1) + '</td>' +
                    '<td class="celda-material">' + escapar(f.nombre) + '</td>' +
                    '<td>' + escapar(f.medida) + '</td>' +
                    '<td>' + (f.detalle ? escapar(f.detalle) : '<span class="text-muted">—</span>') + '</td>' +
                    '<td>' + escapar(f.fecha) + '</td>' +
                    '<td class="text-right font-weight-bold">' + f.cantidad.toLocaleString('en-US') + '</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-danger btn-xs" onclick="borrarFila(' + i + ')">' +
                    '<i class="fas fa-trash"></i> Borrar</button></td></tr>';
            }).join('');

            $('#matriz tbody').html(html || '<tr><td colspan="7" class="text-center text-muted py-5">' +
                '<i class="fas fa-box-open fa-2x mb-2 d-block"></i>' +
                (proyectoActual ? 'Aún no hay materiales. Use «Agregar Material».' : 'Seleccione un proyecto para agregar materiales.') +
                '</td></tr>');
            $('#contador-filas').text(textoItems());
            $('#btn-guardar, #btn-pdf').prop('disabled', !filas.length);
        }

        // ── Guardar ───────────────────────────────────────────────
        function datosCompletos() {
            if (!$('#fecha').val()) { toastr.error('Fecha es requerida'); return false; }
            if (!proyectoActual) { toastr.error('Seleccione un proyecto'); return false; }
            if (!filas.length) { toastr.error('Agregue al menos un material'); return false; }
            return true;
        }

        function preguntaGuardar() {
            if (!datosCompletos()) return;

            Swal.fire({
                title: '¿Guardar salida?',
                text: textoItems() + ' en el detalle',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, guardar'
            }).then(function (result) {
                if (result.isConfirmed) guardarSalida();
            });
        }

        function avisoServidor(titulo, html) {
            Swal.fire({ title: titulo, html: html, icon: 'warning', confirmButtonColor: '#2156af', confirmButtonText: 'Entendido' });
        }

        function guardarSalida() {
            var formData = new FormData();
            formData.append('fecha', $('#fecha').val());
            formData.append('proyecto', proyectoActual);
            formData.append('descripcion', $('#descripcion').val());
            formData.append('fichaNombre', $('#nombre_recibe').val());
            formData.append('fichaTalonario', $('#n_talonario').val());
            formData.append('fichaNoEquipo', $('#no_equipo').val());
            formData.append('fichaMotorista', $('#motorista').val());
            formData.append('fichaCodigo', $('#codigo').val());
            formData.append('contenedorArray', JSON.stringify(filas.map(function (f) {
                return { infoIdEntradaDeta: f.idLote, infoCantidad: f.cantidad };
            })));

            openLoading();
            axios.post(urlAdmin + '/admin/salida/guardar', formData)
                .then(function (response) {
                    closeLoading();
                    var r = response.data;

                    if (r.success === 10) {
                        Swal.fire({
                            title: 'Salida Registrada',
                            icon: 'success',
                            allowOutsideClick: false,
                            confirmButtonColor: '#28a745',
                            confirmButtonText: 'Aceptar'
                        }).then(function (result) { if (result.isConfirmed) location.reload(); });
                    } else if (r.success === 2) {
                        avisoServidor('Cantidad no disponible',
                            '<b>' + escapar(r.nombre_material) + '</b><br><br>' +
                            'Solicitado: <b>' + escapar(r.cantidad_pedida) + '</b><br>' +
                            'Disponible: <b>' + escapar(r.disponible) + '</b>');
                    } else if (r.success === 4) {
                        avisoServidor('Fecha inválida',
                            'El material <b>' + escapar(r.nombre_material) + '</b> tiene fecha de ingreso <b>' + escapar(r.fecha_ingreso) + '</b>.<br><br>' +
                            'La fecha de salida (<b>' + escapar(r.fecha_salida) + '</b>) no puede ser anterior al ingreso.');
                    } else {
                        toastr.error({
                            0: 'Datos incompletos o cantidad no válida',
                            1: 'Agregue al menos un material',
                            3: 'El proyecto está cerrado',
                            5: 'Hay materiales que no pertenecen al proyecto seleccionado'
                        }[r.success] || 'Error al guardar');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }

        // ── PDF del talonario (se abre en otra pestaña, no guarda) ─
        function generarPdfTalonario() {
            if (!datosCompletos()) return;

            var campos = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                fecha: $('#fecha').val(),
                proyecto: proyectoActual,
                descripcion: $('#descripcion').val(),
                n_talonario: $('#n_talonario').val(),
                nombre_recibe: $('#nombre_recibe').val(),
                no_equipo: $('#no_equipo').val(),
                motorista: $('#motorista').val(),
                codigo: $('#codigo').val(),
                contenedorArray: JSON.stringify(filas.map(function (f) {
                    return { infoIdEntradaDeta: f.idLote, infoCantidad: f.cantidad, nombreMaterial: f.nombre };
                }))
            };

            var form = $('<form method="POST" target="_blank">').attr('action', urlAdmin + '/admin/reporte/talonario/salida');
            $.each(campos, function (nombre, valor) {
                $('<input type="hidden">').attr('name', nombre).val(valor).appendTo(form);
            });
            form.appendTo('body');
            form[0].submit();
            form.remove();
        }
    </script>

@endsection
