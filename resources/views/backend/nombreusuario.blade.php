{{-- Nombre del usuario en la esquina superior derecha (perfil y cerrar sesión están en el menú izquierdo) --}}
<li class="nav-item">
    <span class="nav-link text-dark">
        <i class="fas fa-user-circle mr-1"></i>
        {{ Auth::guard('admin')->user()->nombre }}
    </span>
</li>
