@extends('adminlte::page')

@section('title', 'Inventario de Proyectos')

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('content_header')
    <h1>Inventario de Proyectos</h1>
@stop

@php
    // campos: lo que pide cada reporte. firmas: su clave en Reportes → Firmas.
    $grupos = [
        'activo' => [
            '' => [
                ['ruta' => 'quetengopor/proyectos/pdf', 'campos' => ['proyecto'], 'icono' => 'fa-boxes', 'nombre' => 'Un proyecto',
                    'ayuda' => 'Entradas, salidas y existencia de cada material, con precio y total.'],
                ['ruta' => 'quetengopor/proyectos/totalizado-desglosado/pdf', 'campos' => ['proyecto'], 'icono' => 'fa-tags', 'nombre' => 'Un proyecto, por lote',
                    'ayuda' => 'Una línea por cada ingreso, con precio unitario, conteo físico y diferencia.'],
                ['ruta' => 'quetengopor/proyectos/totalizado/pdf', 'campos' => [], 'icono' => 'fa-list', 'nombre' => 'Todos los proyectos',
                    'ayuda' => 'La existencia de cada material sumada entre todos los proyectos, sin precio.'],
                ['ruta' => 'quetengopor/proyectos/totalizado-precio/pdf', 'campos' => ['conteo'], 'icono' => 'fa-dollar-sign', 'nombre' => 'Todos, por precio unitario',
                    'ayuda' => 'Igual que el anterior, pero con una línea por cada precio.'],
                ['ruta' => 'consolidado/materiales/pdf', 'campos' => ['materiales'], 'icono' => 'fa-search', 'nombre' => 'Solo algunos materiales',
                    'ayuda' => 'Cuánto hay entre todos los proyectos de los materiales que elija.'],
            ],
        ],
        'cerrado' => [
            'Lo que hay ahora en bodega' => [
                ['ruta' => 'cerrado/conteo/pdf', 'campos' => ['proyecto'], 'icono' => 'fa-clipboard-check', 'nombre' => 'Un proyecto, para conteo físico',
                    'ayuda' => 'Cada material sumado en una línea, con su total y sin precio unitario.'],
                ['ruta' => 'cerrado/lote/pdf', 'campos' => ['proyecto'], 'icono' => 'fa-tags', 'nombre' => 'Un proyecto, por lote',
                    'ayuda' => 'Una línea por cada ingreso, con su precio unitario.'],
                ['ruta' => 'cerrados/totalizado/pdf', 'campos' => [], 'icono' => 'fa-list', 'nombre' => 'Todos los proyectos',
                    'ayuda' => 'Cada material sumado entre todos los proyectos, con su total.'],
                ['ruta' => 'cerrados/totalizado-desglosado/pdf', 'campos' => ['conteo'], 'icono' => 'fa-dollar-sign', 'nombre' => 'Todos, por precio unitario',
                    'ayuda' => 'Una línea por material, proyecto y precio.'],
                ['ruta' => 'cerrados/consolidado/materiales/pdf', 'campos' => ['materiales'], 'icono' => 'fa-search', 'nombre' => 'Solo algunos materiales',
                    'ayuda' => 'Cuánto hay entre todos los proyectos de los materiales que elija.'],
            ],
            'Al cierre y después' => [
                ['ruta' => 'inventario/sobranteterminado/proy', 'campos' => ['proyecto'], 'icono' => 'fa-flag-checkered', 'nombre' => 'Lo que sobró al cierre', 'firmas' => 'terminado',
                    'ayuda' => 'El sobrante registrado el día del cierre. Los movimientos posteriores no lo cambian.'],
                ['ruta' => 'inventario/destino/sobrantes', 'final' => '/proyecto', 'campos' => ['proyecto', 'fechas'], 'icono' => 'fa-share', 'nombre' => 'Transferido a otro proyecto', 'firmas' => 'destino',
                    'ayuda' => 'Sobrantes que pasaron a un proyecto de inversión pública.'],
                ['ruta' => 'inventario/destino/sobrantes', 'final' => '/general', 'campos' => ['proyecto', 'fechas'], 'icono' => 'fa-tools', 'nombre' => 'Salida general', 'firmas' => 'destino',
                    'ayuda' => 'Sobrantes usados en mantenimiento de instalaciones municipales.'],
                ['ruta' => 'inventario/destino/sobrantesdescriptivo', 'campos' => ['proyecto', 'fechas'], 'icono' => 'fa-align-left', 'nombre' => 'Descriptivo de destinos', 'firmas' => 'destino',
                    'ayuda' => 'Todos los destinos juntos: transferencias, salidas generales y reservas.'],
            ],
        ],
    ];
@endphp

@section('content')
    <style>
        .card-info { border: none; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .seccion-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%); padding: 12px 18px; }
        .seccion-header h3 { color: #fff; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .field-label { font-size: 11px; font-weight: 700; color: #6b7a99; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; display: block; }

        /* Opciones que se eligen con un clic (son radios) */
        .opciones { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); grid-gap: 10px; margin-bottom: 18px; }
        .opcion { margin: 0; padding: 12px 14px; border: 2px solid #dbe4f3; border-radius: 8px; cursor: pointer; font-weight: 400; }
        .opcion:hover { border-color: #9db8e6; }
        .opcion input { position: absolute; opacity: 0; }
        .opcion b { display: block; color: #1a3a6b; }
        .opcion small { color: #6b7a99; }
        .opcion.elegida { border-color: #2156af; background: #eef4ff; }
        .opcion:focus-within { box-shadow: 0 0 0 3px rgba(33,86,175,.25); }
    </style>

    <section class="content">
        <div class="container-fluid">
            <form class="card card-info" onsubmit="event.preventDefault(); generarPdf();">
                <div class="seccion-header">
                    <h3><i class="fas fa-file-pdf mr-2"></i>Generar reporte</h3>
                </div>
                <div class="card-body">

                    <span class="field-label">Proyectos</span>
                    <div class="opciones" role="radiogroup" aria-label="Proyectos">
                        <label class="opcion">
                            <input type="radio" name="estado" value="activo" checked>
                            <b><i class="fas fa-play-circle mr-1"></i> En ejecución</b>
                            <small>{{ $proyectos->count() }} proyectos</small>
                        </label>
                        <label class="opcion">
                            <input type="radio" name="estado" value="cerrado">
                            <b><i class="fas fa-lock mr-1"></i> Cerrados</b>
                            <small>{{ $transferido->count() }} proyectos</small>
                        </label>
                    </div>

                    @foreach($grupos as $estado => $secciones)
                        <div class="reportes" data-estado="{{ $estado }}" @if($estado !== 'activo') style="display:none" @endif>
                            @foreach($secciones as $titulo => $reportes)
                                <span class="field-label">{{ $titulo ?: 'Reporte' }}</span>
                                <div class="opciones" role="radiogroup" aria-label="{{ $titulo ?: 'Reporte' }}">
                                    @foreach($reportes as $r)
                                        <label class="opcion">
                                            <input type="radio" name="reporte-{{ $estado }}" value="{{ $r['ruta'] }}" data-campos="{{ implode(' ', $r['campos']) }}"
                                                   data-final="{{ $r['final'] ?? '' }}" data-firmas="{{ $r['firmas'] ?? '' }}" @checked($loop->first && $loop->parent->first)>
                                            <b><i class="fas {{ $r['icono'] }} mr-1"></i> {{ $r['nombre'] }}</b>
                                            <small>{{ $r['ayuda'] }}</small>
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    <div class="campo" data-campo="proyecto">
                        @foreach(['activo' => $proyectos, 'cerrado' => $transferido] as $estado => $lista)
                            <div class="form-group" data-lista="{{ $estado }}">
                                <label class="field-label" for="proyecto-{{ $estado }}">Proyecto <span class="text-danger">*</span></label>
                                <select class="form-control select-proyecto" id="proyecto-{{ $estado }}" style="width: 100%">
                                    <option value=""></option>
                                    @foreach($lista as $dd)
                                        <option value="{{ $dd->id }}" data-cierre="{{ $dd->fecha_cierre ? date('Y-m-d', strtotime($dd->fecha_cierre)) : '' }}">{{ $dd->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div class="campo" data-campo="fechas">
                        <div class="form-row">
                            <div class="form-group col-6 col-md-3">
                                <label class="field-label" for="fecha-desde">Desde <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha-desde">
                            </div>
                            <div class="form-group col-6 col-md-3">
                                <label class="field-label" for="fecha-hasta">Hasta <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha-hasta">
                            </div>
                        </div>
                        <small class="text-muted d-block mb-3" id="ayuda-fechas"></small>
                    </div>

                    <div class="campo" data-campo="materiales">
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-end">
                                <label class="field-label" for="materiales">Materiales <span class="text-danger">*</span> <span id="cuenta-materiales"></span></label>
                                <button type="button" class="btn btn-link btn-sm p-0 mb-1" onclick="$('#materiales').val(null).trigger('change')">Limpiar</button>
                            </div>
                            <select class="form-control" id="materiales" multiple style="width: 100%">
                                @foreach($arrayCatalogoMateriales as $mat)
                                    <option value="{{ $mat->id }}">{{ $mat->nombre }}{{ $mat->unidadMedida ? ' (' . $mat->unidadMedida->nombre . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="campo" data-campo="conteo">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="conteo">
                            <label class="custom-control-label" for="conteo">Incluir columnas para conteo físico</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="#" id="enlace-firmas" target="_blank"><i class="fas fa-signature mr-1"></i> Editar firmas de este reporte</a>
                    <button type="submit" class="btn btn-success ml-auto"><i class="fas fa-file-pdf mr-1"></i> Generar PDF</button>
                </div>
            </form>
        </div>
    </section>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>

    <script>
        var rutaReporte = "{{ url('/admin/reporte') }}";
        var rutaFirmas = "{{ route('reporte.firmas.index') }}";

        $(function () {
            var idioma = { noResults: function () { return 'Búsqueda no encontrada'; } };
            $('.select-proyecto').select2({ theme: 'bootstrap-5', placeholder: 'Seleccione un proyecto...', language: idioma });
            $('#materiales').select2({ theme: 'bootstrap-5', placeholder: 'Buscar y seleccionar materiales...', closeOnSelect: false, language: idioma });

            $(document).on('select2:open', function (e) {
                if (e.target.multiple) return;
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });

            $('#materiales').on('change', function () {
                var n = $(this).val().length;
                $('#cuenta-materiales').text(n ? '(' + n + (n === 1 ? ' elegido)' : ' elegidos)') : '');
            });
            $('#proyecto-cerrado').on('change', ponerFechas);
            $('.opcion input').on('change', pintar);
            pintar();
        });

        function estado() { return $('input[name=estado]:checked').val(); }
        function reporte() { return $('input[name=reporte-' + estado() + ']:checked'); }
        function pide(campo) { return reporte().data('campos').split(' ').indexOf(campo) !== -1; }

        // Muestra solo lo que necesita el reporte elegido
        function pintar() {
            $('.opcion').each(function () { $(this).toggleClass('elegida', $(this).find('input').prop('checked')); });
            $('.reportes').each(function () { $(this).toggle($(this).data('estado') === estado()); });
            $('[data-lista]').each(function () { $(this).toggle($(this).data('lista') === estado()); });
            $('.campo').each(function () { $(this).toggle(pide($(this).data('campo'))); });

            var firmas = reporte().data('firmas');
            $('#enlace-firmas').toggle(!!firmas).attr('href', rutaFirmas + '?reporte=' + firmas);
        }

        // ── Fechas del destino de sobrantes ───────────────────────
        function cierre() { return $('#proyecto-cerrado option:selected').data('cierre') || ''; }

        // Los sobrantes solo se mueven después del cierre: propone desde ese día hasta hoy
        function ponerFechas() {
            var hoy = new Date();
            $('#fecha-desde').val(cierre()).attr('min', cierre());
            $('#fecha-hasta').val(cierre() ? hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0') : '');
            $('#ayuda-fechas').text(cierre() ? 'El proyecto se cerró el ' + textoCierre() + '. Las fechas empiezan desde ese día.' : '');
        }

        function textoCierre() { return cierre().split('-').reverse().join('/'); }

        // ── PDF ───────────────────────────────────────────────────
        function generarPdf() {
            var url = rutaReporte + '/' + reporte().val(), datos = {};

            if (pide('proyecto')) {
                var proyecto = $('#proyecto-' + estado()).val();
                if (!proyecto) { toastr.error('Seleccione un proyecto'); return; }
                url += '/' + proyecto + reporte().data('final');
            }
            if (pide('fechas')) {
                datos.desde = $('#fecha-desde').val();
                datos.hasta = $('#fecha-hasta').val();
                if (!datos.desde || !datos.hasta) { toastr.error('Indique las fechas "Desde" y "Hasta"'); return; }
                if (datos.desde > datos.hasta) { toastr.error('La fecha "Desde" no puede ser mayor que "Hasta"'); return; }
                if (cierre() && datos.desde < cierre()) { toastr.error('La fecha "Desde" no puede ser anterior al cierre: ' + textoCierre()); return; }
            }
            if (pide('materiales')) {
                datos.ids = $('#materiales').val();
                if (!datos.ids.length) { toastr.error('Seleccione al menos un material'); return; }
            }
            if (pide('conteo')) datos.conteo = $('#conteo').prop('checked') ? 1 : 0;

            window.open(url + ($.isEmptyObject(datos) ? '' : '?' + $.param(datos)));
        }
    </script>
@endsection
