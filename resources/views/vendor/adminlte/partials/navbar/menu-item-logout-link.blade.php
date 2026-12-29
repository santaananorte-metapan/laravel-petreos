{{-- Cerrar Sesión está en el menú izquierdo (config/adminlte.php, sección MI CUENTA).
     Su formulario va aquí porque esta barra sale en todas las páginas, sin depender de cada vista. --}}
<li class="d-none">
    <form id="form-cerrar-sesion" action="{{ route('admin.logout') }}" method="POST">
        @csrf
    </form>
    <script>
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#menu-cerrar-sesion')) return;
            e.preventDefault();
            document.getElementById('form-cerrar-sesion').submit();
        });
    </script>
</li>
