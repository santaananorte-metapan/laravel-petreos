@extends('adminlte::page')

@section('title', 'Reportes de Entradas y Salidas')

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('content_header')
    <h1>Reportes de Entradas y Salidas</h1>
@stop

@section('content')
    <style>
        .card-info { border: none; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .seccion-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%); padding: 12px 18px; }
        .seccion-header h3 { color: #fff; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .field-label { font-size: 11px; font-weight: 700; color: #6b7a99; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; display: block; }

        /* Opciones que se eligen con un clic (son radios) */
        .opciones { display: flex; flex-wrap: wrap; margin: 0 -6px 14px; }
        .opcion { flex: 1 1 220px; margin: 0 6px 10px; padding: 12px 14px; border: 2px solid #dbe4f3; border-radius: 8px; cursor: pointer; font-weight: 400; }
        .opcion:hover { border-color: #9db8e6; }
        .opcion input { position: absolute; opacity: 0; }
        .opcion b { display: block; color: #1a3a6b; }
        .opcion small { color: #6b7a99; }
        .opcion.elegida { border-color: #2156af; background: #eef4ff; }
        .opcion:focus-within { box-shadow: 0 0 0 3px rgba(33,86,175,.25); }
    </style>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-info">
                <div class="seccion-header">
                    <h3><i class="fas fa-file-pdf mr-2"></i>Generar reporte</h3>
                </div>
                <form id="form-reporte" onsubmit="event.preventDefault(); generarPdf();">
                    <div class="card-body">

                        <span class="field-label">¿Qué quiere ver?</span>
                        <div class="opciones" role="radiogroup" aria-label="Reporte">
                            <label class="opcion">
                                <input type="radio" name="reporte" value="quehaentrado" checked>
                                <b><i class="fas fa-arrow-circle-down mr-1"></i> Entradas</b>
                                <small>Materiales que ingresaron al proyecto.</small>
                            </label>
                            <label class="opcion">
                                <input type="radio" name="reporte" value="quehasalido">
                                <b><i class="fas fa-arrow-circle-up mr-1"></i> Salidas</b>
                                <small>Todo lo que salió del proyecto, incluidas las transferencias.</small>
                            </label>
                            <label class="opcion">
                                <input type="radio" name="reporte" value="reingresos">
                                <b><i class="fas fa-undo mr-1"></i> Reingresos</b>
                                <small>Materiales que salieron y volvieron a bodega.</small>
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="field-label" for="select-proyecto">Proyecto <span class="text-danger">*</span></label>
                            <select class="form-control" id="select-proyecto" style="width: 100%">
                                <option value=""></option>
                                @foreach($proyectos as $dd)
                                    <option value="{{ $dd->id }}" data-cerrado="{{ $dd->transferido ? '1' : '0' }}">{{ $dd->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-row align-items-end">
                            <div class="form-group col-6 col-md-3">
                                <label class="field-label" for="fecha-desde">Desde</label>
                                <input type="date" class="form-control" id="fecha-desde">
                            </div>
                            <div class="form-group col-6 col-md-3">
                                <label class="field-label" for="fecha-hasta">Hasta</label>
                                <input type="date" class="form-control" id="fecha-hasta">
                            </div>
                            <div class="form-group col-md-6">
                                <button type="button" class="btn btn-outline-primary btn-sm mb-1" onclick="ponerPeriodo('mes')">Este mes</button>
                                <button type="button" class="btn btn-outline-primary btn-sm mb-1" onclick="ponerPeriodo('mes-pasado')">Mes pasado</button>
                                <button type="button" class="btn btn-outline-primary btn-sm mb-1" onclick="ponerPeriodo('anio')">Este año</button>
                                <button type="button" class="btn btn-outline-primary btn-sm mb-1" onclick="ponerPeriodo('todas')">Todas las fechas</button>
                            </div>
                        </div>
                        <small class="text-muted d-block mb-3" id="ayuda-fechas"></small>

                        <span class="field-label">Tipo de reporte</span>
                        <div class="opciones mb-0" role="radiogroup" aria-label="Tipo de reporte">
                            <label class="opcion">
                                <input type="radio" name="tipo" value="1" checked>
                                <b>Juntos</b>
                                <small>Una sola lista: suma cada material por precio, con subtotal por objeto específico.</small>
                            </label>
                            <label class="opcion">
                                <input type="radio" name="tipo" value="2">
                                <b>Separado</b>
                                <small id="ayuda-separado"></small>
                            </label>
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-success"><i class="fas fa-file-pdf mr-1"></i> Generar PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>

    <script>
        var rutaReporte = "{{ url('/admin/reporte') }}";

        var ayudas = {
            quehaentrado: {
                fechas: 'Filtra por la fecha de la entrada. Vacías: todas las fechas.',
                separado: 'Cada entrada aparte, con su fecha, factura y descripción.'
            },
            quehasalido: {
                fechas: 'Filtra por la fecha de la salida. Vacías: todas las fechas.',
                separado: 'Cada salida aparte, con su fecha y descripción. Señala las que fueron por transferencia.'
            },
            reingresos: {
                fechas: 'Filtra por la fecha del reingreso. Vacías: todas las fechas.',
                separado: 'Cada reingreso aparte, con su justificación y la fecha de la salida.'
            }
        };

        $(function () {
            $('#select-proyecto').select2({
                theme: 'bootstrap-5',
                placeholder: 'Seleccione un proyecto...',
                templateResult: formatoProyecto,
                templateSelection: formatoProyecto,
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            });

            $(document).on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });

            $('#form-reporte input[type=radio]').on('change', pintarOpciones);
            pintarOpciones();
        });

        function formatoProyecto(opcion) {
            if (!opcion.id) return opcion.text;
            var cerrado = $(opcion.element).data('cerrado') == '1';
            return $('<span>').text(' ' + opcion.text).prepend($('<span class="badge">')
                .addClass(cerrado ? 'badge-danger' : 'badge-success').text(cerrado ? 'CERRADO' : 'EN EJECUCIÓN'));
        }

        function elegido(nombre) { return $('input[name=' + nombre + ']:checked').val(); }

        function pintarOpciones() {
            $('.opcion').each(function () { $(this).toggleClass('elegida', $(this).find('input').prop('checked')); });
            $('#ayuda-fechas').text(ayudas[elegido('reporte')].fechas);
            $('#ayuda-separado').text(ayudas[elegido('reporte')].separado);
        }

        // ── Periodos rápidos ──────────────────────────────────────
        function ponerPeriodo(cual) {
            var hoy = new Date(), a = hoy.getFullYear(), m = hoy.getMonth();
            var rango = {
                'mes': [new Date(a, m, 1), new Date(a, m + 1, 0)],
                'mes-pasado': [new Date(a, m - 1, 1), new Date(a, m, 0)],
                'anio': [new Date(a, 0, 1), new Date(a, 11, 31)]
            }[cual];
            $('#fecha-desde').val(rango ? textoFecha(rango[0]) : '');
            $('#fecha-hasta').val(rango ? textoFecha(rango[1]) : '');
        }

        function textoFecha(f) {
            return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
        }

        // ── PDF ───────────────────────────────────────────────────
        function generarPdf() {
            var proyecto = $('#select-proyecto').val();
            var desde = $('#fecha-desde').val();
            var hasta = $('#fecha-hasta').val();

            if (!proyecto) { toastr.error('Seleccione un proyecto'); return; }
            // Con una sola fecha el reporte saldría con todas, sin avisar
            if (!desde !== !hasta) { toastr.error('Indique ambas fechas o deje las dos vacías'); return; }
            if (desde > hasta) { toastr.error('La fecha "Desde" no puede ser mayor que "Hasta"'); return; }

            window.open([rutaReporte, elegido('reporte'), 'proyectos/pdf', proyecto, desde || 'null', hasta || 'null', elegido('tipo')].join('/'));
        }
    </script>
@endsection
