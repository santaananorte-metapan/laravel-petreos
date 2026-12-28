<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Notifications\RestablecerClave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecuperarClaveTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    private function usuario(): Usuario
    {
        $u = new Usuario();
        $u->nombre = 'Prueba';
        $u->usuario = 'prueba';
        $u->email = 'prueba@example.com';
        $u->password = Hash::make('anterior');
        $u->save();

        return $u;
    }

    public function test_flujo_completo(): void
    {
        Notification::fake();
        $u = $this->usuario();

        $this->get('/recuperar-clave')->assertOk()->assertSee('Recuperar contraseña');
        $this->postJson('/recuperar-clave', ['email' => 'Prueba@Example.com'])->assertOk()->assertJson(['success' => 1]);

        $token = null;
        Notification::assertSentTo($u, RestablecerClave::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get("/restablecer-clave/$token?email=prueba@example.com")->assertOk();

        $datos = ['token' => $token, 'email' => 'prueba@example.com', 'password' => 'nueva-clave', 'password_confirmation' => 'nueva-clave'];
        $this->postJson('/restablecer-clave', $datos)->assertOk()->assertJson(['redirigir' => route('login.admin')]);
        // el enlace solo sirve una vez
        $this->postJson('/restablecer-clave', $datos)->assertStatus(422);

        $this->postJson('/login', ['usuario' => 'prueba', 'password' => 'anterior'])->assertJson(['success' => 2]);
        $this->postJson('/login', ['usuario' => 'prueba', 'password' => 'nueva-clave'])->assertJson(['success' => 1]);
        $this->assertAuthenticatedAs($u, 'admin');
    }

    public function test_correo_desconocido_da_la_misma_respuesta(): void
    {
        Notification::fake();
        $this->usuario();

        $conocido = $this->postJson('/recuperar-clave', ['email' => 'prueba@example.com'])->json();
        $desconocido = $this->postJson('/recuperar-clave', ['email' => 'nadie@example.com'])->json();

        $this->assertSame($conocido, $desconocido);
        Notification::assertCount(1);
    }

    public function test_el_correo_se_genera(): void
    {
        $u = $this->usuario();
        $u->sendPasswordResetNotification('abc');

        $html = app('mailer')->getSymfonyTransport()->messages()->first()->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString('/restablecer-clave/abc?email=prueba%40example.com', $html);
    }

    public function test_perfil_guarda_y_valida_el_correo(): void
    {
        $u = $this->usuario();
        $otro = new Usuario();
        $otro->forceFill(['nombre' => 'Otro', 'usuario' => 'otro', 'email' => 'otro@example.com', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');

        $this->get('/admin/editar-perfil/index')->assertOk()->assertSee('prueba@example.com');
        $this->postJson('/admin/editar-perfil/correo', ['email' => 'no-valido'])->assertJson(['success' => 0]);
        $this->postJson('/admin/editar-perfil/correo', ['email' => 'otro@example.com'])->assertJson(['success' => 2]);
        $this->postJson('/admin/editar-perfil/correo', ['email' => 'nuevo@example.com'])->assertJson(['success' => 1]);
        $this->assertSame('nuevo@example.com', $u->fresh()->email);
    }

    public static function codigos(): array
    {
        return array_map(fn ($c) => [$c], [400, 401, 403, 404, 405, 419, 429, 500, 503]);
    }

    #[DataProvider('codigos')]
    public function test_paginas_de_error(int $codigo): void
    {
        config(['app.debug' => false]);
        Route::get('/_error', fn () => abort($codigo));

        $this->get('/_error')->assertStatus($codigo)->assertSee('class="codigo">'.$codigo, false);
    }
}
