<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogoMaterialesTest extends TestCase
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

        DB::table('rubro')->insert(['id' => 1, 'codigo' => '54', 'nombre' => 'BIENES']);
        DB::table('cuenta')->insert(['id' => 1, 'id_rubro' => 1, 'codigo' => '541', 'nombre' => 'CONSUMO']);
        DB::table('objeto_especifico')->insert(['id' => 1, 'id_cuenta' => 1, 'codigo' => '54112', 'nombre' => 'METALICOS']);
        DB::table('unidadmedida')->insert([['id' => 1, 'nombre' => 'LIBRA'], ['id' => 2, 'nombre' => 'CAJA']]);
        DB::table('materiales')->insert([
            ['id' => 1, 'nombre' => 'CLAVO 2"', 'codigo' => null, 'id_medida' => 1, 'id_objespecifico' => 1],
            ['id' => 2, 'nombre' => 'PALA', 'codigo' => 'TRUPER', 'id_medida' => 2, 'id_objespecifico' => 1],
        ]);
        DB::table('tipoproyecto')->insert(['id' => 1, 'nombre' => 'VIGENTE', 'transferido' => 0]);
        DB::table('entradas')->insert(['id' => 1, 'id_tipoproyecto' => 1, 'fecha' => '2026-01-01']);
        DB::table('entradas_detalle')->insert(['id' => 1, 'id_entradas' => 1, 'id_material' => 1, 'cantidad_inicial' => 1500, 'precio' => 1, 'nombre' => 'CLAVO']);
    }

    private function guardar(string $accion, array $datos)
    {
        return $this->postJson('/admin/inventario/' . $accion, $datos + ['nombre' => 'MARTILLO', 'codigo' => '', 'unidad' => 1, 'id_objespecifico' => 1]);
    }

    public function test_listado_bloquea_los_materiales_en_uso(): void
    {
        $this->get('/admin/inventario/index')->assertOk()->assertSee('Nuevo Material');
        $html = $this->get('/admin/inventario/tabla/index')->assertOk()
            ->assertSee('1,500')->assertSee('Marca: TRUPER')->assertSee('54112 — METALICOS')->getContent();
        $this->assertSame([1, 1, 1], [substr_count($html, 'explicarBloqueo('), substr_count($html, 'modalEditar('), substr_count($html, 'borrar(')]);
    }

    public function test_listado_marca_los_repetidos(): void
    {
        $this->get('/admin/inventario/tabla/index')->assertSee('data-repetidos="0"', false)->assertDontSee('data-repetido="1"', false);

        DB::table('materiales')->insert([
            ['id' => 3, 'nombre' => 'pala ', 'codigo' => 'Truper', 'id_medida' => 2, 'id_objespecifico' => 1],
            ['id' => 4, 'nombre' => 'PALA', 'codigo' => null, 'id_medida' => 2, 'id_objespecifico' => 1],
        ]);
        $html = $this->get('/admin/inventario/tabla/index')->assertSee('data-repetidos="1"', false)->getContent();
        $this->assertSame(2, substr_count($html, 'data-repetido="1"'));
    }

    public function test_juntar_pasa_las_entradas_al_que_se_conserva(): void
    {
        DB::table('materiales')->insert([
            ['id' => 3, 'nombre' => 'clavo 2" ', 'codigo' => '', 'id_medida' => 1, 'id_objespecifico' => 1],
            ['id' => 4, 'nombre' => 'CLAVO 2"', 'codigo' => null, 'id_medida' => 1, 'id_objespecifico' => 1],
        ]);
        DB::table('entradas_detalle')->insert(['id' => 2, 'id_entradas' => 1, 'id_material' => 3, 'cantidad_inicial' => 20, 'precio' => 2, 'nombre' => 'CLAVO']);

        foreach ([['conservar' => 1], ['conservar' => 1, 'quitar' => [1]], ['conservar' => 1, 'quitar' => [3, 3]],
                  ['conservar' => 1, 'quitar' => [2]], ['conservar' => 1, 'quitar' => [3, 99]]] as $datos) {
            $this->assertNotSame(1, $this->postJson('/admin/inventario/juntar', $datos)->assertOk()->json('success'));
        }
        $this->assertSame(4, DB::table('materiales')->count());
        $this->assertDatabaseHas('entradas_detalle', ['id' => 2, 'id_material' => 3]);

        $this->postJson('/admin/inventario/juntar', ['conservar' => 1, 'quitar' => [3, 4]])->assertJson(['success' => 1]);
        $this->assertSame([1, 2], DB::table('materiales')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('entradas_detalle', ['id' => 2, 'id_material' => 1, 'cantidad_inicial' => 20, 'precio' => 2]);
        $this->get('/admin/inventario/tabla/index')->assertSee('1,520')->assertSee('data-repetidos="0"', false);
    }

    public function test_guardar_valida_datos_y_repetidos(): void
    {
        foreach ([['nombre' => ' '], ['nombre' => str_repeat('x', 301)], ['unidad' => ''], ['unidad' => 99], ['id_objespecifico' => 99],
                  ['nombre' => ' clavo 2" '], ['nombre' => 'pala', 'codigo' => 'truper', 'unidad' => 2]] as $datos) {
            $this->guardar('nuevo', $datos)->assertJson(['success' => 0])->assertJsonStructure(['msg']);
        }
        $this->assertSame(2, DB::table('materiales')->count());

        // Mismo nombre con otra medida o marca sí es otro material
        $this->guardar('nuevo', ['nombre' => 'PALA', 'codigo' => 'PRETUL', 'unidad' => 2])->assertJson(['success' => 1]);
        $this->guardar('nuevo', ['nombre' => 'CLAVO 2"', 'unidad' => 2])->assertJson(['success' => 1]);
        $this->assertDatabaseHas('materiales', ['nombre' => 'CLAVO 2"', 'id_medida' => 2, 'codigo' => null]);
    }

    public function test_solo_se_edita_y_borra_sin_entradas(): void
    {
        $this->guardar('editar', ['id' => 1])->assertJson(['success' => 3]);
        $this->postJson('/admin/inventario/borrar', ['id' => 1])->assertJson(['success' => 3]);

        $this->guardar('editar', ['id' => 2, 'nombre' => 'PALA', 'codigo' => 'TRUPER', 'unidad' => 2])->assertJson(['success' => 1]);
        $this->guardar('editar', ['id' => 2, 'nombre' => 'PALA REDONDA'])->assertJson(['success' => 1]);
        $this->assertDatabaseHas('materiales', ['id' => 2, 'nombre' => 'PALA REDONDA', 'id_medida' => 1]);
        $this->postJson('/admin/inventario/borrar', ['id' => 2])->assertJson(['success' => 1]);
        $this->guardar('editar', ['id' => 2])->assertJson(['success' => 2]);
    }
}
