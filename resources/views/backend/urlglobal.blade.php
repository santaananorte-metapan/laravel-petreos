<!-- URL GLOBAL PETICIONES POST          /petreos.com       -->
<script type="text/javascript">
    const urlAdmin = "{{ url('/')  }}"
</script>

<!-- ICONO GLOBAL DE LAS PESTAÑAS -->
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/escudo-blanco.png') }}">

<!-- CERRAR SESIÓN DESDE EL MENÚ IZQUIERDO (se envía por POST con el token CSRF) -->
@push('js')
    <form id="form-cerrar-sesion" action="{{ route('admin.logout') }}" method="POST" style="display:none">
        @csrf
    </form>
    <script>
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#menu-cerrar-sesion')) return;
            e.preventDefault();
            document.getElementById('form-cerrar-sesion').submit();
        });
    </script>
@endpush
