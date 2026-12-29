@extends('adminlte::page')

@section('title', 'Reporte por Periodos')

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('content_header')
    <h1>Reporte por Periodos</h1>
@stop

@section('content')
    <style>
        .card-info { border: none; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .seccion-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%); padding: 12px 18px; }
        .seccion-header h3 { color: #fff; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .field-label { font-size: 11px; font-weight: 700; color: #6b7a99; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; display: block; }
    </style>

    <section class="content">
        <div class="container-fluid">
            <form class="card card-info" id="form-pdf" action="{{ url('/admin/reporte/proyectos/periodos/pdf') }}" method="POST" target="_blank" autocomplete="off">
                @csrf
                <div class="seccion-header">
                    <h3><i class="fas fa-exchange-alt mr-2"></i>Movimientos por proyecto y periodo</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted">Con cuánto empezó cada material en el periodo, qué entró, qué salió y cuánto quedó, en cantidad y en dinero.</p>

                    <div class="form-group">
                        <label class="field-label" for="proyecto">Proyecto <span class="text-danger">*</span></label>
                        <select class="form-control" id="proyecto" name="idproy" style="width: 100%">
                            <option value=""></option>
                            @foreach($proyectos as $p)
                                @php $inicio = $p->transferido ? $p->fecha_cierre : $p->primera_entrada; @endphp
                                <option value="{{ $p->id }}" data-cerrado="{{ $p->transferido ? '1' : '0' }}"
                                        data-inicio="{{ $inicio ? date('Y-m-d', strtotime($inicio)) : '' }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                        <small class="d-block mt-1 text-muted" id="ayuda-proyecto"></small>
                    </div>

                    <div class="form-row align-items-end">
                        <div class="form-group col-6 col-md-3">
                            <label class="field-label" for="fecha-desde">Desde <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha-desde" name="desde">
                        </div>
                        <div class="form-group col-6 col-md-3">
                            <label class="field-label" for="fecha-hasta">Hasta <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha-hasta" name="hasta">
                        </div>
                        <div class="form-group col-md-6">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-periodo="mes">Este mes</button>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-periodo="mes-pasado">Mes pasado</button>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-periodo="anio">Este año</button>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-periodo="todo" id="btn-todo">Desde el inicio</button>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ route('reporte.firmas.index', ['reporte' => 'periodos']) }}" target="_blank"><i class="fas fa-signature mr-1"></i> Editar firmas de este reporte</a>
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
        $(function () {
            $('#proyecto').select2({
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

            $('#proyecto').on('change', function () {
                $('#ayuda-proyecto').text(cerrado()
                    ? 'Se cerró el ' + textoCorto(inicio()) + '. El periodo empieza desde ese día e incluye lo que salió después, también por transferencia.'
                    : 'En ejecución. Incluye entradas, salidas y reingresos.' + (inicio() ? ' Su primera entrada fue el ' + textoCorto(inicio()) + '.' : ' Todavía no tiene entradas.'));
                $('#btn-todo').text(cerrado() ? 'Desde el cierre' : 'Desde el inicio');
                $('#fecha-desde').attr('min', cerrado() ? inicio() : null);
                // Un periodo anterior al cierre no sirve: propone todo lo que sí se puede ver
                if (cerrado() && $('#fecha-desde').val() < inicio()) ponerPeriodo('todo');
            });

            $('[data-periodo]').on('click', function () { ponerPeriodo($(this).data('periodo')); });

            $('#form-pdf').on('submit', function (e) {
                var error = validar();
                if (error) { e.preventDefault(); toastr.error(error); }
            });
        });

        function opcion() { return $('#proyecto option:selected'); }
        function cerrado() { return opcion().data('cerrado') == '1'; }
        function inicio() { return opcion().data('inicio') || ''; }
        function textoCorto(f) { return f.split('-').reverse().join('/'); }

        function formatoProyecto(o) {
            if (!o.id) return o.text;
            var esCerrado = $(o.element).data('cerrado') == '1';
            return $('<span>').text(' ' + o.text).prepend($('<span class="badge">')
                .addClass(esCerrado ? 'badge-danger' : 'badge-success').text(esCerrado ? 'CERRADO' : 'EN EJECUCIÓN'));
        }

        function ponerPeriodo(cual) {
            var hoy = new Date(), a = hoy.getFullYear(), m = hoy.getMonth(), rango;

            if (cual === 'todo') {
                if (!$('#proyecto').val()) { toastr.error('Seleccione un proyecto'); return; }
                if (!inicio()) { toastr.error('Este proyecto todavía no tiene entradas'); return; }
                rango = [inicio(), textoFecha(hoy)];
            } else {
                rango = {
                    'mes': [new Date(a, m, 1), new Date(a, m + 1, 0)],
                    'mes-pasado': [new Date(a, m - 1, 1), new Date(a, m, 0)],
                    'anio': [new Date(a, 0, 1), new Date(a, 11, 31)]
                }[cual].map(textoFecha);

                if (cerrado() && rango[1] < inicio()) { toastr.error('El proyecto se cerró después, el ' + textoCorto(inicio())); return; }
                if (cerrado() && rango[0] < inicio()) rango[0] = inicio();
            }
            $('#fecha-desde').val(rango[0]);
            $('#fecha-hasta').val(rango[1]);
        }

        function textoFecha(f) {
            return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
        }

        function validar() {
            var desde = $('#fecha-desde').val(), hasta = $('#fecha-hasta').val();
            if (!$('#proyecto').val()) return 'Seleccione un proyecto';
            if (!desde || !hasta) return 'Indique las fechas "Desde" y "Hasta"';
            if (desde > hasta) return 'La fecha "Desde" no puede ser mayor que "Hasta"';
            if (cerrado() && desde < inicio()) return 'La fecha "Desde" no puede ser anterior al cierre: ' + textoCorto(inicio());
        }
    </script>
@endsection
