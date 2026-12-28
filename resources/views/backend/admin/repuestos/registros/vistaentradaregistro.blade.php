@extends('adminlte::page')

@section('title', 'Registro de Entradas')

@section('content_header')
    <h1>Registro de Entradas</h1>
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

        /* ── Tabla de detalle ── */
        #matriz { min-width: 760px; }
        #matriz thead th {
            background: #2f6bc9; color: #fff; font-size: 11px; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase;
            border-color: #2f6bc9; padding: 10px 12px; white-space: nowrap;
        }
        #matriz tbody td { vertical-align: middle; font-size: 14px; padding: 9px 12px; }
        #matriz tbody td.celda-material { font-weight: 600; overflow-wrap: anywhere; }
        #matriz tfoot td { background: #f4f7fc; font-weight: 700; padding: 12px; border-top: 2px solid #d5def0; }
        #total-general { color: #1e7e34; font-size: 1.1rem; }

        /* ── Resultados del buscador ── */
        .buscador-material { position: relative; }
        .droplista { display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 9; }
        .droplista .dropdown-menu {
            position: static !important; float: none; width: 100%; max-height: 260px;
            overflow-y: auto; margin: 2px 0 0; padding: 4px 0; box-shadow: 0 6px 18px rgba(16,24,40,.15);
        }
        .droplista hr { display: none; }
        .droplista li { padding: 7px 12px; cursor: pointer; font-size: 14px; }
        .droplista li:hover { background: #eaf0fb; }
        .droplista li a { color: #212529; text-decoration: none; margin: 0 !important; }
        .droplista .sin-resultados { padding: 10px 12px; color: #6c757d; cursor: default; }
    </style>

    <div id="divcontenedor">

        {{-- ══ Información de la entrada ══ --}}
        <section class="content">
            <div class="container-fluid">
                <div class="card card-info">
                    <div class="seccion-header">
                        <h3><i class="fas fa-info-circle mr-2"></i>Información de ingreso</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="fecha"><i class="fas fa-calendar-alt mr-1"></i>Fecha <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="field-label" for="lote"><i class="fas fa-file-invoice mr-1"></i>Factura <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="100" id="lote" placeholder="No. de factura">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="field-label" for="descripcion"><i class="fas fa-align-left mr-1"></i>Descripción <small>(Opcional)</small></label>
                                <input type="text" class="form-control" autocomplete="off" maxlength="800" id="descripcion" placeholder="Descripción de la entrada…">
                            </div>
                            <div class="col-12 form-group mb-0">
                                <label class="field-label" for="select-proyecto"><i class="fas fa-map-marker-alt mr-1"></i>Proyecto <span class="text-danger">*</span></label>
                                <select class="form-control" id="select-proyecto" style="width: 100%">
                                    <option value="" selected disabled>Seleccionar Proyecto</option>
                                    @foreach($arrayProyecto as $sel)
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
                        <h3><i class="fas fa-list mr-2"></i>Detalle de ingreso <span class="contador ml-2" id="contador-filas"></span></h3>
                        <button type="button" onclick="abrirModal()" class="btn btn-light btn-sm">
                            <i class="fas fa-plus mr-1"></i> Agregar Material
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="matriz">
                                <thead>
                                <tr>
                                    <th style="width: 50px" class="text-center">#</th>
                                    <th>Material</th>
                                    <th style="width: 18%">Detalle</th>
                                    <th style="width: 100px" class="text-right">Cantidad</th>
                                    <th style="width: 130px" class="text-right">Precio Unit.</th>
                                    <th style="width: 150px" class="text-right">Subtotal</th>
                                    <th style="width: 90px" class="text-center">Opciones</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                <tr>
                                    <td colspan="5" class="text-right">TOTAL GENERAL</td>
                                    <td id="total-general" class="text-right"></td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="card-body text-right">
                        <button type="button" class="btn btn-success" id="btn-guardar" onclick="preguntaGuardar()">
                            <i class="fas fa-save mr-1"></i> Guardar Entrada
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══ Modal: agregar material ══ --}}
        <div class="modal fade" id="modalRepuesto" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header" style="background: #2156af">
                        <h4 class="modal-title" style="color: #fff"><i class="fas fa-box-open mr-2"></i>Agregar Material</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar" style="color: #fff">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formulario-repuesto" onsubmit="event.preventDefault(); agregarFila();">
                        <div class="modal-body">
                            <div class="form-group">
                                <label class="field-label" for="repuesto">Material <span class="text-danger">*</span></label>
                                <div class="buscador-material">
                                    <input id="repuesto" type="text" class="form-control" autocomplete="off" maxlength="400"
                                           placeholder="Escriba el nombre y elija de la lista…">
                                    <div class="droplista"></div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label class="field-label" for="cantidad">Cantidad <span class="text-danger">*</span></label>
                                    <input type="number" id="cantidad" min="1" max="1000000" step="1" class="form-control" autocomplete="off" placeholder="0">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="field-label" for="precio-producto">Precio unitario <span class="text-danger">*</span> <small>(máx. 4 decimales)</small></label>
                                    <input type="number" id="precio-producto" min="0" max="999999.9999" step="any" class="form-control" autocomplete="off" placeholder="0.00">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="field-label" for="preview-subtotal">Subtotal</label>
                                    <input type="text" id="preview-subtotal" class="form-control font-weight-bold text-success" readonly tabindex="-1" placeholder="$0.00">
                                </div>
                            </div>
                            <div class="form-group mb-0">
                                <label class="field-label" for="codigo">Detalle <small>(Opcional)</small></label>
                                <input type="text" id="codigo" maxlength="100" class="form-control" autocomplete="off">
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-primary" formnovalidate><i class="fas fa-plus mr-1"></i> Agregar</button>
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
        var filas = [];          // materiales agregados: { idMaterial, nombre, cantidad, codigo, precio }
        var idMaterial = null;   // material elegido en el buscador
        var esperaBusqueda = null, numeroBusqueda = 0;

        $(function () {
            var hoy = new Date();
            // Fecha local (toJSON usa UTC y por la noche daría el día siguiente)
            $('#fecha').val(hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0'));

            $('#select-proyecto').select2({
                theme: 'bootstrap-5',
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            });

            $('#cantidad, #precio-producto').on('input', function () {
                var c = parseFloat($('#cantidad').val()), p = parseFloat($('#precio-producto').val());
                $('#preview-subtotal').val(c && p ? dinero(c * p) : '');
            });

            $('#repuesto').on('input', buscarMaterial);
            $('.droplista').on('click', 'a', function (e) { e.preventDefault(); });
            $(document).on('click', function () { $('.droplista').hide(); });
            $('#modalRepuesto').on('shown.bs.modal', function () { $('#repuesto').focus(); });

            pintarTabla();
        });

        function escapar(texto) {
            return $('<div>').text(texto).html();
        }

        function dinero(valor) {
            return '$' + valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
        }

        // ── Buscador ──────────────────────────────────────────────
        function buscarMaterial() {
            // Al cambiar el texto hay que volver a elegir de la lista
            idMaterial = null;
            clearTimeout(esperaBusqueda);
            var numero = ++numeroBusqueda;
            var texto = $('#repuesto').val().trim();

            if (!texto) { $('.droplista').hide().empty(); return; }

            esperaBusqueda = setTimeout(function () {
                axios.post(urlAdmin + '/admin/buscar/material', { query: texto })
                    .then(function (response) {
                        if (numero !== numeroBusqueda) return; // ya hay una búsqueda más nueva
                        $('.droplista').html(response.data || '<div class="dropdown-menu d-block"><div class="sin-resultados">No se encontraron materiales</div></div>').show();
                    })
                    .catch(function () {
                        if (numero === numeroBusqueda) toastr.error('Error al buscar materiales');
                    });
            }, 250);
        }

        // La llama cada resultado de la lista
        function modificarValor(elemento) {
            numeroBusqueda++;
            idMaterial = elemento.id;
            $('#repuesto').val($(elemento).text().trim());
            $('.droplista').hide();
            $('#cantidad').focus();
        }

        // ── Agregar y quitar materiales ───────────────────────────
        function limpiarFormulario() {
            document.getElementById('formulario-repuesto').reset();
            clearTimeout(esperaBusqueda);
            numeroBusqueda++;
            idMaterial = null;
            $('.droplista').hide().empty();
        }

        function abrirModal() {
            limpiarFormulario();
            $('#modalRepuesto').modal('show');
        }

        function agregarFila() {
            var cantidad = $('#cantidad').val(), precio = $('#precio-producto').val();

            if (!idMaterial) { toastr.error('Elija un material de la lista'); $('#repuesto').focus(); return; }
            if (cantidad === '') { toastr.error('Cantidad es requerida'); return; }
            if (!/^\d+$/.test(cantidad) || Number(cantidad) <= 0) { toastr.error('Cantidad debe ser un número entero mayor que cero'); return; }
            if (Number(cantidad) > 1000000) { toastr.error('Cantidad máximo 1 millón'); return; }
            if (precio === '') { toastr.error('Precio es requerido'); return; }
            if (!/^\d*\.?\d{0,4}$/.test(precio)) { toastr.error('Precio debe ser un número positivo de máximo 4 decimales'); return; }
            // La base guarda hasta 6 enteros y 4 decimales
            if (Number(precio) >= 1000000) { toastr.error('Precio debe ser menor que 1 millón'); return; }

            filas.push({
                idMaterial: idMaterial,
                nombre: $('#repuesto').val(),
                cantidad: cantidad,
                codigo: $('#codigo').val().trim(),
                precio: precio
            });

            pintarTabla();
            toastr.success('Agregado');
            limpiarFormulario();
            $('#repuesto').focus();
        }

        function borrarFila(indice) {
            filas.splice(indice, 1);
            pintarTabla();
        }

        function totalGeneral() {
            return filas.reduce(function (suma, f) { return suma + f.cantidad * f.precio; }, 0);
        }

        function textoItems() {
            return filas.length + (filas.length === 1 ? ' ítem' : ' ítems');
        }

        function pintarTabla() {
            var html = filas.map(function (f, i) {
                return '<tr>' +
                    '<td class="text-center text-muted">' + (i + 1) + '</td>' +
                    '<td class="celda-material">' + escapar(f.nombre) + '</td>' +
                    '<td>' + (f.codigo ? escapar(f.codigo) : '<span class="text-muted">—</span>') + '</td>' +
                    '<td class="text-right">' + Number(f.cantidad).toLocaleString('en-US') + '</td>' +
                    '<td class="text-right">' + dinero(Number(f.precio)) + '</td>' +
                    '<td class="text-right font-weight-bold">' + dinero(f.cantidad * f.precio) + '</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-danger btn-xs" onclick="borrarFila(' + i + ')">' +
                    '<i class="fas fa-trash"></i> Borrar</button></td></tr>';
            }).join('');

            $('#matriz tbody').html(html || '<tr><td colspan="7" class="text-center text-muted py-5">' +
                '<i class="fas fa-box-open fa-2x mb-2 d-block"></i>Aún no hay materiales. Use «Agregar Material».</td></tr>');
            $('#total-general').text(dinero(totalGeneral()));
            $('#contador-filas').text(textoItems());
            $('#btn-guardar').prop('disabled', !filas.length);
        }

        // ── Guardar ───────────────────────────────────────────────
        function preguntaGuardar() {
            if (!$('#fecha').val()) { toastr.error('Fecha es requerida'); return; }
            if (!$('#select-proyecto').val()) { toastr.error('Proyecto es requerido'); return; }
            if (!filas.length) { toastr.error('Agregue al menos un material'); return; }

            Swal.fire({
                title: '¿Guardar entrada?',
                text: textoItems() + ' por un total de ' + dinero(totalGeneral()),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, guardar'
            }).then(function (result) {
                if (result.isConfirmed) guardarEntrada();
            });
        }

        function guardarEntrada() {
            var formData = new FormData();
            formData.append('fecha', $('#fecha').val());
            formData.append('descripcion', $('#descripcion').val());
            formData.append('lote', $('#lote').val());
            formData.append('tipoproyecto', $('#select-proyecto').val());
            formData.append('contenedorArray', JSON.stringify(filas.map(function (f) {
                return { idMaterial: f.idMaterial, infoCantidad: f.cantidad, infoCodigo: f.codigo, infoPrecio: f.precio };
            })));

            openLoading();
            axios.post(urlAdmin + '/admin/entradas/guardar', formData)
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Registrado correctamente');
                        filas = [];
                        $('#descripcion').val('');
                        pintarTabla();
                    } else if (response.data.success === 2) {
                        toastr.error('El proyecto ya está cerrado');
                    } else {
                        toastr.error(response.data.msg || 'Error al guardar');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }
    </script>

@endsection
