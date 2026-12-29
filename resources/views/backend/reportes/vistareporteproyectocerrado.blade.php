@extends('adminlte::page')

@section('title', 'Informe de Proyecto Cerrado')

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    @include('backend.nombreusuario')
@endsection

@section('content_header')
    <h1>Informe de Proyecto Cerrado</h1>
@stop

@section('content')
    <style>
        .card-info { border: none; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 18px rgba(33,86,175,.13); }
        .seccion-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; background: linear-gradient(135deg, #1a3a6b 0%, #2156af 100%); padding: 12px 18px; }
        .seccion-header h3 { color: #fff; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .seccion-header span { color: #cfdcf5; font-size: 13px; }
        .field-label { font-size: 11px; font-weight: 700; color: #6b7a99; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; display: block; }
    </style>

    <section class="content">
        <div class="container-fluid">
            <form class="card card-info" id="form-pdf" action="{{ url('/admin/reporte/proyectos/cerrado/pdf') }}" method="POST" target="_blank" autocomplete="off">
                @csrf
                <div class="seccion-header">
                    <h3><i class="fas fa-flag-checkered mr-2"></i>Inventario físico de materiales sobrantes</h3>
                    <span>GEAD-001-INFO</span>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="field-label" for="proyecto">Proyecto cerrado <span class="text-danger">*</span></label>
                        <select class="form-control" id="proyecto" name="idproy" style="width: 100%">
                            <option value=""></option>
                            @foreach($proyectosCerrados as $p)
                                <option value="{{ $p->id }}" data-cierre="{{ $p->fecha_cierre ? date('d/m/Y', strtotime($p->fecha_cierre)) : '' }}"
                                        data-materiales="{{ $p->materiales }}" data-total="{{ number_format($p->total, 2) }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                        <small id="resumen" class="d-block mt-1 text-muted">El informe muestra lo que sobró el día del cierre.</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="field-label" for="noproyecto">No. de proyecto</label>
                            <input type="text" class="form-control" id="noproyecto" name="noproyecto" maxlength="100">
                        </div>
                        <div class="form-group col-md-8">
                            <label class="field-label" for="acuerdo">Acuerdo de aprobación</label>
                            <input type="text" class="form-control" id="acuerdo" name="acuerdo" maxlength="300" placeholder="Ej: Acuerdo No. 123-2025">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="field-label" for="departamento">Unidad solicitante</label>
                            <select class="form-control" id="departamento" name="iddepto" style="width: 100%">
                                <option value=""></option>
                                @foreach($departamentos as $d)
                                    <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="field-label" for="jefe">Jefe o encargado de la unidad</label>
                            <input type="text" class="form-control" id="jefe" name="jefe" maxlength="200" placeholder="Nombre completo">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="field-label" for="justificacion">Justificación del sobrante</label>
                            <textarea class="form-control" id="justificacion" name="justificacion" rows="3" maxlength="2000" placeholder="Por qué quedaron materiales sobrantes"></textarea>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="field-label" for="observaciones">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3" maxlength="2000"></textarea>
                        </div>
                    </div>
                    <small class="text-muted">Lo que deje vacío sale en blanco en el PDF. Estos datos no se guardan.</small>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ route('reporte.firmas.index', ['reporte' => 'cerrado']) }}" target="_blank"><i class="fas fa-signature mr-1"></i> Editar firmas de este reporte</a>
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
            var idioma = { noResults: function () { return 'Búsqueda no encontrada'; } };
            $('#proyecto').select2({ theme: 'bootstrap-5', placeholder: 'Seleccione un proyecto...', language: idioma });
            $('#departamento').select2({ theme: 'bootstrap-5', placeholder: 'Seleccione una unidad...', allowClear: true, language: idioma });

            $(document).on('select2:open', function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (campo) campo.focus();
            });

            $('#proyecto').on('change', function () {
                var opcion = $(this).find('option:selected');
                // Casi todos los nombres terminan con su número: "... METAPAN - 24200014"
                var numero = opcion.text().match(/(\d{7,8})[\s.\-]*$/);
                $('#noproyecto').val(numero ? numero[1] : '');

                var n = opcion.data('materiales');
                $('#resumen').toggleClass('text-danger', !n).toggleClass('text-muted', !!n)
                    .text('Se cerró el ' + opcion.data('cierre') + (n ? '. Sobraron ' + n + (n === 1 ? ' material' : ' materiales') + ' por $' + opcion.data('total') + '.'
                        : ' sin materiales sobrantes, así que no hay informe que generar.'));
            });

            $('#form-pdf').on('submit', function (e) {
                var error = !$('#proyecto').val() ? 'Seleccione un proyecto'
                    : !$('#proyecto option:selected').data('materiales') ? 'Este proyecto cerró sin materiales sobrantes' : '';
                if (error) { e.preventDefault(); toastr.error(error); }
            });
        });
    </script>
@endsection
