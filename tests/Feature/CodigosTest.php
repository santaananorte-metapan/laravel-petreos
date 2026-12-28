<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CodigosTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');

        DB::table('rubro')->insert([
            ['id' => 1, 'codigo' => '51', 'nombre' => 'REMUNERACIONES'],
            ['id' => 2, 'codigo' => '54', 'nombre' => 'BIENES'],
        ]);
        DB::table('cuenta')->insert([
            ['id' => 5, 'id_rubro' => 1, 'codigo' => '511', 'nombre' => 'PERMANENTES'],
            ['id' => 6, 'id_rubro' => 2, 'codigo' => '541', 'nombre' => 'CONSUMO'],
        ]);
        DB::table('objeto_especifico')->insert([
            ['id' => 8, 'id_cuenta' => 5, 'codigo' => '51101', 'nombre' => 'SUELDOS'],
            ['id' => 9, 'id_cuenta' => 6, 'codigo' => '54101', 'nombre' => 'ALIMENTOS'],
        ]);
    }

    public function test_se_navega_de_rubro_a_cuenta_y_a_objeto_especifico(): void
    {
        $this->get('/admin/rubro/tabla/index')->assertOk()
            ->assertSee('/admin/cuenta/index?rubro=1', false)->assertSee('Cuentas (1)');

        $this->get('/admin/cuenta/index?rubro=1')->assertOk()->assertSee('Cuentas del rubro 51 — REMUNERACIONES');
        $this->get('/admin/cuenta/tabla/index?rubro=1')->assertOk()
            ->assertSee('PERMANENTES')->assertDontSee('CONSUMO')
            ->assertSee('/admin/objetoespecifico/index?cuenta=5', false)->assertSee('Objetos específicos (1)');

        $this->get('/admin/objetoespecifico/index?cuenta=5')->assertOk()
            ->assertSee('/admin/cuenta/index?rubro=1', false)->assertSee('cuenta 511 — PERMANENTES');
        $this->get('/admin/objetoespecifico/tabla/index?cuenta=5')->assertOk()
            ->assertSee('SUELDOS')->assertDontSee('ALIMENTOS');
    }

    public function test_sin_rubro_o_cuenta_valida_vuelve_a_rubros(): void
    {
        foreach (['cuenta/index', 'cuenta/index?rubro=99', 'objetoespecifico/index', 'objetoespecifico/index?cuenta=99'] as $url) {
            $this->get('/admin/' . $url)->assertRedirect('/admin/rubro/index');
        }
    }

    public function test_solo_se_borra_lo_que_no_se_usa(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::table('materiales')->insert(['id' => 1, 'nombre' => 'PAN', 'id_medida' => 1, 'id_objespecifico' => 9]);

        // En uso: sin botón y rechazado por el servidor
        $this->get('/admin/rubro/tabla/index')->assertDontSee('borrar(');
        $this->get('/admin/cuenta/tabla/index?rubro=1')->assertDontSee('borrar(');
        $this->get('/admin/objetoespecifico/tabla/index?cuenta=6')->assertDontSee('borrar(');
        $this->postJson('/admin/rubro/borrar', ['id' => 1])->assertJson(['success' => 3]);
        $this->postJson('/admin/cuenta/borrar', ['id' => 5])->assertJson(['success' => 3]);
        $this->postJson('/admin/objetoespecifico/borrar', ['id' => 9])->assertJson(['success' => 3]);

        // Sin uso: se libera de abajo hacia arriba
        $this->get('/admin/objetoespecifico/tabla/index?cuenta=5')->assertSee('borrar(8)');
        $this->postJson('/admin/objetoespecifico/borrar', ['id' => 8])->assertJson(['success' => 1]);
        $this->get('/admin/cuenta/tabla/index?rubro=1')->assertSee('borrar(5)');
        $this->postJson('/admin/cuenta/borrar', ['id' => 5])->assertJson(['success' => 1]);
        $this->get('/admin/rubro/tabla/index')->assertSee('borrar(1)')->assertDontSee('borrar(2)');
        $this->postJson('/admin/rubro/borrar', ['id' => 1])->assertJson(['success' => 1]);
        $this->postJson('/admin/rubro/borrar', ['id' => 1])->assertJson(['success' => 2]);

        $this->assertSame([1, 1, 1], [DB::table('rubro')->count(), DB::table('cuenta')->count(), DB::table('objeto_especifico')->count()]);
    }
}
