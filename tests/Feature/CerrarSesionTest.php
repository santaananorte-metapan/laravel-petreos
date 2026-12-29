<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CerrarSesionTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    /** Toda página con menú debe traer el formulario, una sola vez. */
    public function test_todas_las_paginas_con_menu_pueden_cerrar_sesion(): void
    {
        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        Gate::before(fn () => true);

        $revisadas = 0;
        foreach (Route::getRoutes() as $ruta) {
            if (!in_array('GET', $ruta->methods()) || !in_array('auth:admin', $ruta->gatherMiddleware())
                || $ruta->parameterNames() || str_ends_with($ruta->uri(), '/pdf')) {
                continue;
            }
            $html = (string) $this->actingAs($u, 'admin')->get($ruta->uri())->getContent();
            if (!str_contains($html, 'id="menu-cerrar-sesion"')) continue;

            $this->assertSame(1, substr_count($html, 'id="form-cerrar-sesion"'), $ruta->uri());
            $revisadas++;
        }
        $this->assertGreaterThan(20, $revisadas);

        $this->post('/logout')->assertRedirect(route('login.admin'));
        $this->assertGuest('admin');
    }
}
