<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistorialEntradasTest extends TestCase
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

        DB::table('tipoproyecto')->insert([
            ['id' => 1, 'nombre' => 'VIGENTE', 'transferido' => 0, 'fecha_cierre' => null],
            ['id' => 3, 'nombre' => 'CERRADO', 'transferido' => 1, 'fecha_cierre' => '2026-01-10'],
        ]);
        $this->insertar('materiales', ['id' => 1, 'nombre' => 'CLAVO']);
        foreach ([1 => 1, 2 => 3] as $id => $proyecto) {
            $this->insertar('entradas', ['id' => $id, 'id_tipoproyecto' => $proyecto, 'fecha' => '2026-01-01']);
            $this->insertar('entradas_detalle', ['id' => $id, 'id_entradas' => $id, 'id_material' => 1, 'cantidad_inicial' => 10, 'precio' => 2.5, 'codigo' => 'COD-' . $id, 'nombre' => 'CLAVO']);
        }
    }

    private function insertar(string $tabla, array $fila): void
    {
        foreach (Schema::getColumns($tabla) as $c) {
            if (!$c['nullable'] && !$c['auto_increment'] && $c['default'] === null) {
                $fila[$c['name']] ??= 1;
            }
        }
        DB::table($tabla)->insert($fila);
    }

    private function enviar(string $accion, array $datos)
    {
        return $this->postJson('/admin/historial/entradas/' . $accion, $datos);
    }

    public function test_el_listado_muestra_materiales_y_total(): void
    {
        $this->get('/admin/historial/entradas/tabla?proyecto=1')->assertOk()->assertSee('$25.00')->assertDontSee('CERRADO');
        $this->get('/admin/historial/entradas/tabla?proyecto=3')->assertOk()->assertDontSee('eliminar(', false);
    }

    public function test_edita_la_entrada_y_rechaza_datos_invalidos(): void
    {
        $datos = ['id' => 1, 'fecha' => '2026-01-05', 'factura' => 'F-9', 'descripcion' => ''];
        foreach ([['fecha' => ''], ['fecha' => 'x'], ['factura' => str_repeat('x', 101)], ['descripcion' => str_repeat('x', 801)]] as $cambio) {
            $this->assertNotEmpty($this->enviar('editar', $cambio + $datos)->assertJson(['success' => 0])->json('msg'));
        }
        $this->assertNull(DB::table('entradas')->where('factura', 'F-9')->first());

        $this->enviar('editar', $datos)->assertJson(['success' => 1]);
        $this->assertSame('F-9', DB::table('entradas')->where('id', 1)->value('factura'));
    }

    public function test_edita_el_material_y_rechaza_precios_invalidos(): void
    {
        foreach (['', '-1', 'abc', '1.23456', '1000000'] as $precio) {
            $this->enviar('detalle/editar', ['id' => 1, 'codigo' => 'N', 'precio' => $precio])->assertJson(['success' => 0]);
        }
        $this->assertEquals(2.5, DB::table('entradas_detalle')->where('id', 1)->value('precio'));

        $this->enviar('detalle/editar', ['id' => 1, 'codigo' => 'N', 'precio' => '3.1234'])->assertJson(['success' => 1]);
        $this->assertEquals(3.1234, DB::table('entradas_detalle')->where('id', 1)->value('precio'));
    }

    public function test_un_proyecto_cerrado_no_se_edita_ni_se_borra(): void
    {
        $antes = [DB::table('entradas')->get()->toJson(), DB::table('entradas_detalle')->get()->toJson()];

        $this->enviar('editar', ['id' => 2, 'fecha' => '2026-01-05'])->assertJson(['success' => 0]);
        $this->enviar('detalle/editar', ['id' => 2, 'precio' => '9'])->assertJson(['success' => 0]);
        $this->enviar('eliminar', ['id' => 2])->assertJson(['success' => 5]);
        $this->enviar('detalle/eliminar', ['id' => 2])->assertJson(['success' => 2]);

        $this->assertSame($antes, [DB::table('entradas')->get()->toJson(), DB::table('entradas_detalle')->get()->toJson()]);
    }

    public function test_borra_solo_si_no_tiene_salidas(): void
    {
        $this->insertar('salidas', ['id' => 1, 'id_tipoproyecto' => 1, 'es_transferencia' => 0, 'fecha' => '2026-01-12']);
        $this->insertar('salidas_detalle', ['id' => 1, 'id_salida' => 1, 'id_entrada_detalle' => 1, 'cantidad_salida' => 3]);
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 4]);

        DB::table('salidas_detalle')->delete();
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 1]);
        $this->assertSame([2], DB::table('entradas')->pluck('id')->all());
        $this->assertSame([2], DB::table('entradas_detalle')->pluck('id')->all());
    }
}
