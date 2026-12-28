<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnidadMedidaTest extends TestCase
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

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::table('unidadmedida')->insert([['id' => 1, 'nombre' => 'GALON'], ['id' => 2, 'nombre' => 'PIE']]);
        DB::table('materiales')->insert(['id' => 1, 'nombre' => 'PINTURA', 'id_medida' => 1, 'id_objespecifico' => 1]);
    }

    public function test_listado_separa_medidas_en_uso_y_libres(): void
    {
        $this->get('/admin/unidadmedida/index')->assertOk()->assertSee('Nueva Medida');
        $html = $this->get('/admin/unidadmedida/tabla/index')->assertOk()->assertSee('En uso')->assertSee('Sin uso')->getContent();
        $this->assertSame([1, 1, 1], [substr_count($html, 'explicarBloqueo('), substr_count($html, 'modalEditar('), substr_count($html, 'borrar(')]);
    }

    public function test_guardar_valida_nombre_y_repetidos(): void
    {
        foreach (['', '   ', str_repeat('x', 101), ' galon '] as $medida) {
            $this->postJson('/admin/unidadmedida/nuevo', ['medida' => $medida])->assertJson(['success' => 0])->assertJsonStructure(['msg']);
        }
        $this->postJson('/admin/unidadmedida/editar', ['id' => 2, 'medida' => 'Galon'])->assertJson(['success' => 0]);
        $this->assertSame(2, DB::table('unidadmedida')->count());

        $this->postJson('/admin/unidadmedida/nuevo', ['medida' => ' SACO '])->assertJson(['success' => 1]);
        $this->assertDatabaseHas('unidadmedida', ['nombre' => 'SACO']);
        $this->postJson('/admin/unidadmedida/editar', ['id' => 2, 'medida' => 'pie'])->assertJson(['success' => 1]);
        $this->assertDatabaseHas('unidadmedida', ['id' => 2, 'nombre' => 'pie']);
    }

    public function test_medida_en_uso_no_se_edita_ni_borra(): void
    {
        $this->postJson('/admin/unidadmedida/editar', ['id' => 1, 'medida' => 'LITRO'])->assertJson(['success' => 3]);
        $this->postJson('/admin/unidadmedida/borrar', ['id' => 1])->assertJson(['success' => 3]);
        $this->postJson('/admin/unidadmedida/borrar', ['id' => 2])->assertJson(['success' => 1]);
        $this->postJson('/admin/unidadmedida/editar', ['id' => 99, 'medida' => 'X'])->assertJson(['success' => 2]);
        $this->assertSame(['GALON'], DB::table('unidadmedida')->pluck('nombre')->all());
    }
}
