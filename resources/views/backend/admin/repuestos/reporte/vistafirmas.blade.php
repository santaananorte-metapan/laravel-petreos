@extends('adminlte::page')

@section('title', 'Firmas de los reportes')

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    @include('backend.nombreusuario')
@endsection

@section('content_header')
    <h1>Firmas de los reportes</h1>
@stop

@section('content')
    <style>
        .card-info { border: none; border-radius: 10px; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .seccion-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%); padding: 12px 18px; border-radius: 10px 10px 0 0; }
        .seccion-header h3 { color: #fff; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .field-label { font-size: 11px; font-weight: 700; color: #6b7a99; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; display: block; }
        .grupo { border-top: 1px solid #e4eaf5; padding-top: 14px; margin-top: 16px; }
        .grupo h4 { font-size: 14px; font-weight: 700; color: #1a3a6b; margin-bottom: 10px; }

        .medida { margin-bottom: 12px; }
        .medida label { font-weight: 600; font-size: 13px; margin: 0; }
        .medida .controles { display: flex; align-items: center; }
        .medida input[type=range] { flex: 1; min-width: 0; margin-right: 12px; }
        .medida input[type=number] { width: 78px; text-align: right; }
        .medida .unidad { width: 24px; margin-left: 6px; color: #6b7a99; font-size: 12px; }
        .medida small { color: #6b7a99; }

        /* La vista previa acompaña mientras se mueven los controles */
        @media (min-width: 992px) {
            .previa { position: sticky; top: 66px; }
            .previa .mesa { max-height: calc(100vh - 160px); }
        }
        .mesa { background: #e9edf4; padding: 16px; overflow: auto; border-radius: 0 0 10px 10px; }
        #hoja { position: relative; margin: 0 auto; background: #fff; box-shadow: 0 1px 8px rgba(0,0,0,.25); overflow: hidden; }
        #hoja iframe { border: 0; transform-origin: 0 0; display: block; }
    </style>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-5">
                    <form class="card card-info" id="form-firmas" onsubmit="event.preventDefault(); guardar();" autocomplete="off">
                        <div class="seccion-header">
                            <h3><i class="fas fa-signature mr-2"></i>Editar firmas</h3>
                        </div>
                        <div class="card-body">
                            <label class="field-label" for="reporte">Reporte</label>
                            <select class="form-control" id="reporte" style="width: 100%">
                                @foreach($reportes as $clave => $r)
                                    <option value="{{ $clave }}" @selected(request('reporte') === $clave)>{{ $r['nombre'] }}{{ $r['codigo'] ? ' — ' . $r['codigo'] : '' }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Se genera en: <span id="donde"></span></small>

                            <div class="grupo">
                                <h4>Textos</h4>
                                <div id="bloques"></div>
                                <small class="text-muted" id="nota-textos"></small>
                            </div>

                            <div class="grupo">
                                <h4>Espacios</h4>
                                <div class="custom-control custom-checkbox mb-3">
                                    <input type="checkbox" class="custom-control-input" id="salto">
                                    <label class="custom-control-label" for="salto">Aplicar salto de página</label>
                                    <small class="d-block text-muted">Las firmas empiezan siempre en una hoja nueva.</small>
                                </div>
                                <div id="espacios"></div>
                                <div class="form-group mb-0" id="grupo-linea">
                                    <label class="field-label" for="linea">Línea para escribir</label>
                                    <select class="form-control" id="linea">
                                        <option value="lado">Al lado de FIRMA, NOMBRE y CARGO</option>
                                        <option value="debajo">Debajo de FIRMA, NOMBRE y CARGO</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grupo">
                                <h4>Tamaño de letra</h4>
                                <div id="tamanos"></div>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between flex-wrap">
                            <button type="button" class="btn btn-default" onclick="restaurar()"><i class="fas fa-undo mr-1"></i> Valores originales</button>
                            <button type="submit" class="btn btn-success" id="btn-guardar"><i class="fas fa-save mr-1"></i> Guardar</button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-7">
                    <div class="card card-info previa">
                        <div class="seccion-header">
                            <h3><i class="fas fa-eye mr-2"></i>Vista previa</h3>
                            <div>
                                <span class="badge badge-warning mr-2" id="sin-guardar" style="display:none">Sin guardar</span>
                                <button type="button" class="btn btn-light btn-sm" onclick="verPdf()"><i class="fas fa-file-pdf mr-1"></i> Ver PDF de prueba</button>
                            </div>
                        </div>
                        <div class="mesa">
                            <div id="hoja"><iframe id="papel" title="Vista previa de las firmas"></iframe></div>
                            <small class="text-muted d-block text-center mt-2">La tabla y las observaciones son un ejemplo. En el reporte, las firmas que no caben pasan juntas a la hoja siguiente.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        var ruta = "{{ url('/admin/reporte/firmas') }}";
        var reportes = @json($reportes);
        var medidas = @json($medidas);
        var editando = {};   // lo que se ve en pantalla, por reporte: cambiar de reporte no pierde cambios
        var actual = null, espera = null, pedido = 0;

        $(function () {
            $.each(reportes, function (clave, r) { editando[clave] = copiar(r.actual); });

            document.getElementById('papel').contentDocument.write(
                '<!DOCTYPE html><html><head><style>' +
                "@font-face{font-family:Arial;src:url('{{ asset('fonts/DejaVuSansCondensed.ttf') }}')}" +
                "@font-face{font-family:Arial;font-weight:bold;src:url('{{ asset('fonts/DejaVuSansCondensed-Bold.ttf') }}')}" +
                'html,body{margin:0;overflow:hidden}#c{padding:60px 57px}pagebreak{display:block;margin:0 -57px;box-sizing:border-box}</style></head><body><div id="c"></div></body></html>');
            document.getElementById('papel').contentDocument.close();
            document.getElementById('papel').contentDocument.fonts.ready.then(ajustarHoja);

            // El texto se lee de la opción porque cambia al marcar "(sin guardar)"
            var texto = function (opcion) { return opcion.element ? $(opcion.element).text() : opcion.text; };
            $('#reporte').select2({
                theme: 'bootstrap-5',
                templateResult: texto,
                templateSelection: texto,
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            });
            $(document).on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });
            $('#reporte').on('change', function () { abrir(this.value); });
            $('#linea').on('change', function () { editando[actual].linea = this.value; cambio(); });
            $('#salto').on('change', function () { editando[actual].salto = this.checked; cambio(); });
            $('#bloques').on('input', 'input', function () {
                editando[actual].bloques[$(this).data('i')][$(this).data('campo')] = this.value; cambio();
            });
            $('#espacios, #tamanos').on('input', 'input', function () {
                editando[actual].medidas[$(this).data('medida')] = this.value === '' ? '' : Number(this.value);
                $(this).siblings('input').val(this.value);
                cambio();
            });
            $(window).on('resize', ajustarHoja);
            window.addEventListener('beforeunload', function (e) {
                if (Object.keys(reportes).some(tieneCambios)) { e.preventDefault(); e.returnValue = ''; }
            });

            abrir($('#reporte').val());
        });

        function copiar(o) { return JSON.parse(JSON.stringify(o)); }
        // Compara por valor: el orden de las claves puede cambiar entre lo original y lo guardado
        function resumen(c) {
            return JSON.stringify([c.linea, !!c.salto, c.bloques.map(function (b) { return [b.titulo, b.texto || '']; }),
                Object.keys(c.medidas).sort().map(function (k) { return [k, c.medidas[k]]; })]);
        }
        function tieneCambios(clave) { return resumen(editando[clave]) !== resumen(reportes[clave].actual); }

        // ── Formulario ────────────────────────────────────────────
        function abrir(clave) {
            actual = clave;
            var r = reportes[clave], datos = editando[clave];
            $('#donde').text(r.donde);

            var $bloques = $('#bloques').empty();
            datos.bloques.forEach(function (b, i) {
                var $fila = $('<div class="form-row">').appendTo($bloques);
                campoTexto($fila, 'col-sm-5', 'Título ' + (i + 1), i, 'titulo', b.titulo, 60);
                campoTexto($fila, 'col-sm-7', 'Nombre o cargo ' + (i + 1), i, 'texto', b.texto, 200)
                    .prop('disabled', r.textos === 'guardado');
            });
            $('#nota-textos').text({
                fijo: '',
                sugerido: 'El nombre o cargo es el que aparece escrito al llenar el documento; ahí todavía se puede cambiar.',
                guardado: 'El nombre o cargo sale de cada acta guardada, por eso no se edita aquí.'
            }[r.textos]);

            $('#espacios, #tamanos').empty();
            $.each(medidas, function (medida, d) {
                if (medida in datos.medidas) campoMedida(medida, d, datos.medidas[medida]);
            });
            $('#linea').val(datos.linea);
            $('#salto').prop('checked', datos.salto);
            $('#grupo-linea').toggle(!r.solo_linea);
            cambio(true);
        }

        function campoTexto($fila, ancho, etiqueta, i, campo, valor, largo) {
            var id = campo + '-' + i;
            var $campo = $('<input type="text" class="form-control">')
                .attr({ id: id, maxlength: largo }).data({ i: i, campo: campo }).val(valor);
            $('<div class="form-group">').addClass(ancho)
                .append($('<label class="field-label">').attr('for', id).text(etiqueta), $campo).appendTo($fila);
            return $campo;
        }

        function campoMedida(medida, d, valor) {
            var letra = medida.indexOf('tam_') === 0, solo = reportes[actual].solo_linea;
            var nombre = solo && medida === 'tam_titulo' ? 'Título' : (solo && medida === 'tam_texto' ? 'Texto de abajo' : d[2]);
            var comunes = { min: d[0], max: d[1], step: letra ? .5 : 1 };
            var id = 'm-' + medida;
            $('<div class="medida">').append(
                $('<label>').attr('for', id).text(nombre),
                $('<div class="controles">').append(
                    $('<input type="range">').attr(comunes).attr('aria-label', nombre).data('medida', medida).val(valor),
                    $('<input type="number" class="form-control form-control-sm">').attr(comunes).attr('id', id).data('medida', medida).val(valor),
                    $('<span class="unidad">').text(letra ? 'pt' : 'px')),
                d[3] ? $('<small>').text(d[3]) : ''
            ).appendTo(letra ? '#tamanos' : '#espacios');
        }

        // ── Vista previa ──────────────────────────────────────────
        function cambio(yaMismo) {
            $('#sin-guardar').toggle(tieneCambios(actual));
            $('#reporte option').each(function () {
                var limpio = $(this).text().replace(/ \(sin guardar\)$/, '');
                $(this).text(limpio + (tieneCambios(this.value) ? ' (sin guardar)' : ''));
            });
            $('#reporte').trigger('change.select2');
            clearTimeout(espera);
            espera = setTimeout(pintar, yaMismo === true ? 0 : 90);
        }

        function datosEnviar() { return $.extend({ reporte: actual }, editando[actual]); }

        function pintar() {
            var este = ++pedido;
            axios.post(ruta + '/vista', datosEnviar())
                .then(function (r) {
                    // Las respuestas pueden llegar en desorden: vale la última
                    if (este !== pedido || r.data.success !== 1) return;
                    document.getElementById('papel').contentDocument.getElementById('c').innerHTML = r.data.html;
                    ajustarHoja();
                })
                .catch(function () { if (este === pedido) toastr.error('No se pudo cargar la vista previa'); });
        }

        function ajustarHoja() {
            if (!actual) return;
            var ancho = reportes[actual].horizontal ? 1056 : 816, alto = reportes[actual].horizontal ? 816 : 1056;
            var papel = document.getElementById('papel');
            papel.style.width = ancho + 'px';

            // Completa la primera hoja y deja una franja gris antes de la segunda
            var salto = papel.contentDocument.querySelector('pagebreak'), franja = 16;
            if (salto) {
                var resto = Math.max(0, alto - salto.offsetTop);
                salto.style.height = (resto + franja + 60) + 'px';
                salto.style.background = 'linear-gradient(#fff ' + resto + 'px, #c3cad6 ' + resto + 'px, #c3cad6 ' + (resto + franja) + 'px, #fff ' + (resto + franja) + 'px)';
                alto = 2 * alto + franja;
            }
            alto = Math.max(alto, papel.contentDocument.getElementById('c').offsetHeight);
            var escala = Math.min(1, $('.mesa').width() / ancho);
            papel.style.height = alto + 'px';
            papel.style.transform = 'scale(' + escala + ')';
            $('#hoja').css({ width: ancho * escala, height: alto * escala });
        }

        function verPdf() {
            var $form = $('<form method="POST" target="_blank">').attr('action', ruta + '/pdf')
                .append($('<input type="hidden" name="_token">').val("{{ csrf_token() }}"),
                    $('<input type="hidden" name="datos">').val(JSON.stringify(datosEnviar())));
            $form.appendTo('body').submit().remove();
        }

        // ── Guardar ───────────────────────────────────────────────
        function restaurar() {
            var textos = editando[actual].bloques;
            editando[actual] = copiar(reportes[actual].original);
            // Los nombres de personas no tienen un valor original al cual volver
            if (reportes[actual].personas) {
                editando[actual].bloques.forEach(function (b, i) { b.texto = textos[i].texto; });
            }
            abrir(actual);
            toastr.info('Pulse Guardar para que los reportes salgan así');
        }

        function guardar() {
            var clave = actual, enviado = copiar(editando[clave]);
            openLoading();
            $('#btn-guardar').prop('disabled', true);
            axios.post(ruta + '/guardar', datosEnviar())
                .then(function (r) {
                    if (r.data.success === 1) {
                        reportes[clave].actual = enviado;
                        cambio();
                        toastr.success('Firmas guardadas');
                    } else {
                        toastr.error(r.data.mensaje || 'No se pudo guardar');
                    }
                })
                .catch(function () { toastr.error('No se pudo guardar'); })
                .then(function () { closeLoading(); $('#btn-guardar').prop('disabled', false); });
        }
    </script>
@endsection
