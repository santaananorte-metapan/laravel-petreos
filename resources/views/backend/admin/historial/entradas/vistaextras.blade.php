@extends('adminlte::page')

@section('title', 'Agregar Extras — Entrada #' . $entrada->id)

@section('content_header')
    <h1>Agregar Extras a Entrada</h1>
@stop

@section('plugins.Sweetalert2', true)
@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>
    @include('backend.nombreusuario')
@endsection

@section('content')
    <style>
        table { table-layout: fixed; }
        .cursor-pointer:hover { cursor: pointer; color: #401fd2; font-weight: bold; }
        *:focus { outline: none; }
        #fila-total td {
            font-weight: bold;
            background-color: #f4f6f9;
            font-size: 1.05rem;
        }
    </style>

    <div id="divcontenedor">

        {{-- Info de la entrada existente --}}
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-10">
                        <div class="card card-gray-dark">
                            <div class="card-header">
                                <h3 class="card-title">
                                    Entrada #{{ $entrada->id }} —
                                    {{ $entrada->tipoproyecto->nombre ?? '' }}
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label class="text-muted">Fecha</label>
                                        <p><strong>{{ date('d/m/Y', strtotime($entrada->fecha)) }}</strong></p>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="text-muted">Factura</label>
                                        <p><strong>{{ $entrada->factura ?? '' }}</strong></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted">Descripción</label>
                                        <p><strong>{{ $entrada->descripcion ?? '' }}</strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Botón agregar material --}}
        <section class="content-header">
            <div class="row">
                <button type="button" style="margin-left: 15px" onclick="abrirModal()" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Agregar Material
                </button>
                <a href="{{ route('admin.historial.entradas.index') }}"
                   style="margin-left: 10px"
                   class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </section>

        {{-- Modal buscar material --}}
        <div class="modal fade" id="modalRepuesto">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Agregar Material</h4>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-repuesto">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Material <span style="color:red">*</span></label>
                                    <table class="table" id="matriz-busqueda">
                                        <tbody>
                                        <tr>
                                            <td>
                                                <input id="repuesto" data-info="0" autocomplete="off"
                                                       class="form-control" style="width:100%"
                                                       onkeyup="buscarMaterial(this)" maxlength="400" type="text">
                                                <div class="droplista" style="position:absolute;z-index:9;width:75% !important;"></div>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="form-group">
                                    <label>Cantidad <span style="color:red">*</span></label>
                                    <div class="col-md-6">
                                        <input type="number" id="cantidad" min="0" max="1000000"
                                               class="form-control" autocomplete="off" placeholder="0">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Marca</label>
                                    <div class="col-md-6">
                                        <input type="text" id="codigo" maxlength="100"
                                               class="form-control" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Precio <span style="color:red">*</span></label>
                                    <div class="col-md-3">
                                        <input type="number" min="0" max="1000000" autocomplete="off"
                                               class="form-control" id="precio-producto" placeholder="0.00">
                                    </div>
                                </div>

                                {{-- PREVIEW SUBTOTAL EN MODAL --}}
                                <div class="form-group col-md-4 mt-2">
                                    <label class="control-label text-success" style="font-weight: bold;">
                                        <i class="fas fa-calculator"></i> Subtotal:
                                    </label>
                                    <div>
                                        <input type="text" id="preview-subtotal" class="form-control font-weight-bold text-success"
                                               readonly placeholder="$0.00" style="background:#f4f9f4; font-size: 1.1rem;">
                                    </div>
                                </div>

                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-primary" onclick="agregarFila()">Agregar</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla de detalle a agregar --}}
        <section class="content-header">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h2>Materiales a Agregar</h2>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title">Detalle</h3>
                    </div>
                    <table class="table" id="matriz" style="margin: 0 15px;">
                        <thead>
                        <tr>
                            <th style="width:3%">#</th>
                            <th style="width:32%">Material</th>
                            <th style="width:10%">Cantidad</th>
                            <th style="width:12%">Marca</th>
                            <th style="width:10%">Precio Unit.</th>
                            <th style="width:12%">Subtotal</th>
                            <th style="width:8%">Opciones</th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                        <tr id="fila-total">
                            <td colspan="5" class="text-right">TOTAL GENERAL:</td>
                            <td id="total-general" class="text-success">$0.00</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </section>

        <div class="modal-footer justify-content-between" style="margin-top: 25px;">
            <button type="button" class="btn btn-success" onclick="preguntaGuardar()">
                <i class="fas fa-save mr-1"></i> Guardar Extras
            </button>
        </div>

    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const ID_ENTRADA = {{ $entrada->id }};
        window.seguroBuscador = true;
        window.txtContenedorGlobal = null;

        $(document).ready(function () {
            $(document).click(function () { $(".droplista").hide(); });

            // Al cambiar el texto hay que volver a elegir de la lista
            $('#repuesto').on('input', function () { $(this).attr('data-info', 0); });

            // Calcular subtotal en tiempo real dentro del modal
            $('#cantidad, #precio-producto').on('input', function () {
                calcularPreviewSubtotal();
            });
        });

        function escapar(texto) {
            return $('<div>').text(texto).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function calcularPreviewSubtotal() {
            var cantidad = parseFloat(document.getElementById('cantidad').value) || 0;
            var precio   = parseFloat(document.getElementById('precio-producto').value) || 0;
            document.getElementById('preview-subtotal').value = '$' + (cantidad * precio).toFixed(4);
        }

        function recalcularTotal() {
            var total = 0;
            $("input[name='arraySubtotal[]']").each(function () {
                total += parseFloat($(this).attr('data-subtotal')) || 0;
            });
            document.getElementById('total-general').textContent = '$' + total.toFixed(4);
        }

        document.getElementById('cantidad').addEventListener('keypress', function (e) {
            if (e.key < '0' || e.key > '9') e.preventDefault();
        });

        function abrirModal() {
            document.getElementById("formulario-repuesto").reset();
            $('#repuesto').attr('data-info', '0');
            document.getElementById('preview-subtotal').value = '';
            $('#modalRepuesto').modal({ backdrop: 'static', keyboard: false });
        }

        function agregarFila() {
            var repuesto    = document.querySelector('#repuesto');
            var nomRepuesto = repuesto.value;
            var cantidad    = document.getElementById('cantidad').value;
            var codigo      = document.getElementById('codigo').value;
            var precio      = document.getElementById('precio-producto').value;

            var reglaEntero  = /^[0-9]\d*$/;
            var reglaDecimal = /^(\d{1,6}(\.\d{0,4})?|\.\d{1,4})$/;

            if (repuesto.dataset.info == 0) { toastr.error('Material es requerido'); return; }
            if (cantidad === '')            { toastr.error('Cantidad es requerida'); return; }
            if (!cantidad.match(reglaEntero)) { toastr.error('Cantidad debe ser entero'); return; }
            if (cantidad <= 0)              { toastr.error('Cantidad debe ser mayor a 0'); return; }
            if (precio === '')              { toastr.error('Precio es requerido'); return; }
            if (!precio.match(reglaDecimal)){ toastr.error('Precio debe ser menor que 1 millón y tener máximo 4 decimales'); return; }
            if (precio < 0)                 { toastr.error('Precio no puede ser negativo'); return; }

            var subtotal = (parseFloat(cantidad) * parseFloat(precio)).toFixed(4);
            var nFilas   = $('#matriz > tbody > tr').length + 1;

            var markup = `<tr>
                <td><p id="fila${nFilas}" class="form-control" style="max-width:65px">${nFilas}</p></td>
                <td><input name="descripcionArray[]" disabled data-info="${repuesto.dataset.info}" value="${escapar(nomRepuesto)}" class="form-control" type="text"></td>
                <td><input name="cantidadArray[]" disabled value="${cantidad}" class="form-control" type="number"></td>
                <td><input name="codigoArray[]" disabled value="${escapar(codigo)}" class="form-control" type="text"></td>
                <td><input name="arrayPrecio[]" data-precio="${precio}" disabled value="$${precio}" class="form-control" type="text"></td>
                <td><input name="arraySubtotal[]" data-subtotal="${subtotal}" disabled value="$${subtotal}" class="form-control font-weight-bold text-success" type="text"></td>
                <td><button type="button" class="btn btn-danger btn-block" onclick="borrarFila(this)">Borrar</button></td>
            </tr>`;

            $("#matriz tbody").append(markup);
            recalcularTotal();

            document.getElementById("formulario-repuesto").reset();
            document.getElementById('preview-subtotal').value = '';
            $('#repuesto').attr('data-info', '0');
            $('#modalRepuesto').modal('hide');
            toastr.success('Material agregado');
        }

        function borrarFila(el) {
            el.closest('tr').remove();
            setearFila();
            recalcularTotal();
        }

        function setearFila() {
            // Solo el cuerpo: la fila del total no lleva número
            $('#matriz > tbody > tr').each(function (i) {
                $(this).find('td:first p').text(i + 1);
            });
        }

        function buscarMaterial(e) {
            if (seguroBuscador) {
                seguroBuscador = false;
                var row = $(e).closest('tr');
                txtContenedorGlobal = e;
                let texto = e.value;
                if (texto === '') $(e).attr('data-info', 0);

                axios.post(urlAdmin + '/admin/buscar/material', { query: texto })
                    .then((response) => {
                        seguroBuscador = true;
                        $(row).find(".droplista").fadeIn().html(response.data);
                    })
                    .catch(() => { seguroBuscador = true; });
            }
        }

        function modificarValor(edrop) {
            let texto = $(edrop).text();
            $(txtContenedorGlobal).val(texto);
            $(txtContenedorGlobal).attr('data-info', edrop.id);
        }

        function preguntaGuardar() {
            if ($('#matriz > tbody > tr').length === 0) {
                toastr.error('Agrega al menos un material');
                return;
            }

            Swal.fire({
                title: '¿Guardar materiales extras?',
                text: 'Se agregarán a la entrada #' + ID_ENTRADA,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, guardar'
            }).then((result) => {
                if (result.value) {
                    guardarExtras();
                }
            });
        }

        function guardarExtras() {
            var descripcionAtributo = $("input[name='descripcionArray[]']").map(function () { return $(this).attr('data-info'); }).get();
            var cantidad            = $("input[name='cantidadArray[]']").map(function () { return $(this).val(); }).get();
            var codigo              = $("input[name='codigoArray[]']").map(function () { return $(this).val(); }).get();
            var arrayPrecio         = $("input[name='arrayPrecio[]']").map(function () { return $(this).attr('data-precio'); }).get();

            const contenedorArray = [];
            for (var i = 0; i < cantidad.length; i++) {
                contenedorArray.push({
                    idMaterial:   descripcionAtributo[i],
                    infoCantidad: cantidad[i],
                    infoCodigo:   codigo[i],
                    infoPrecio:   arrayPrecio[i],
                });
            }

            openLoading();
            const formData = new FormData();
            formData.append('id_entrada',      ID_ENTRADA);
            formData.append('contenedorArray', JSON.stringify(contenedorArray));

            axios.post(urlAdmin + '/admin/historial/entradas/extras/guardar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.error(response.data.mensaje);
                    } else if (response.data.success === 2) {
                        toastr.success('Materiales agregados correctamente');
                        $("#matriz tbody tr").remove();
                        recalcularTotal();
                    } else {
                        toastr.error(response.data.mensaje || 'Error al guardar');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }
    </script>
@endsection
