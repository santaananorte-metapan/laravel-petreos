<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistroSalidasTest extends TestCase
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

    private function salida(array $items, int $proyecto = 1)
    {
        return $this->postJson('/admin/salida/guardar', [
            'fecha' => '2026-01-12', 'proyecto' => $proyecto,
            'contenedorArray' => json_encode(array_map(fn ($i) => ['infoIdEntradaDeta' => (string) $i[0], 'infoCantidad' => $i[1]], $items)),
        ]);
    }

    private function assertNadaGuardado(): void
    {
        $this->assertSame(0, DB::table('salidas')->count());
        $this->assertSame(0, DB::table('salidas_detalle')->count());
    }

    public function test_guarda_agrupando_el_mismo_lote_y_descuenta(): void
    {
        $this->salida([[1, '4'], [1, '2']])->assertJson(['success' => 10]);
        $this->assertSame([6], DB::table('salidas_detalle')->pluck('cantidad_salida')->map(fn ($c) => (int) $c)->all());

        $this->salida([[1, '5']])->assertJson(['success' => 2, 'disponible' => 4]);
        $this->salida([[1, '4']])->assertJson(['success' => 10]);
    }

    public function test_rechaza_cantidades_invalidas(): void
    {
        foreach (['-5', '0', '1.5', '', 'abc', null] as $cantidad) {
            $this->salida([[1, $cantidad]])->assertJson(['success' => 0]);
        }
        $this->assertNadaGuardado();
    }

    public function test_rechaza_lotes_ajenos_y_proyectos_cerrados(): void
    {
        $this->salida([[1, '1'], [2, '1']])->assertJson(['success' => 5]);
        $this->salida([[99, '1']])->assertJson(['success' => 5]);
        $this->salida([[2, '1']], 3)->assertJson(['success' => 3]);
        $this->assertNadaGuardado();
    }

    public function test_la_ventana_de_cantidad_suma_los_reingresos(): void
    {
        $disponible = fn () => $this->postJson('/admin/buscar/material/disponibilidad', ['id' => 1, 'id_proyecto' => 1])
            ->assertJson(['success' => 1])->json('arrayIngreso.0.cantidadActual');

        $this->salida([[1, '10']])->assertJson(['success' => 10]);
        $this->assertNull($disponible());

        $detalle = DB::table('salidas_detalle')->value('id');
        foreach ([1, 3] as $cantidad) {
            $this->insertar('salidas_detalle_reingreso', ['id_salida_detalle' => $detalle, 'cantidad' => $cantidad, 'fecha' => '2026-01-13']);
        }
        $this->assertEquals(4, $disponible());
        $this->salida([[1, '5']])->assertJson(['success' => 2, 'disponible' => 4]);
        $this->salida([[1, '4']])->assertJson(['success' => 10]);
    }

    public function test_existencias_muestra_solo_lo_que_queda_en_el_proyecto(): void
    {
        $existencias = fn () => array_map('intval', array_column(
            $this->postJson('/admin/salida/existencias', ['id_proyecto' => 1])->assertJson(['success' => 1])->json('materiales'),
            'disponible',
            'id'
        ));

        $this->assertSame([1 => 10], $existencias());

        $this->salida([[1, '10']])->assertJson(['success' => 10]);
        $this->assertSame([], $existencias());

        $this->insertar('salidas_detalle_reingreso', [
            'id_salida_detalle' => DB::table('salidas_detalle')->value('id'), 'cantidad' => 4, 'fecha' => '2026-01-13',
        ]);
        $this->assertSame([1 => 4], $existencias());

        $this->postJson('/admin/salida/existencias')->assertJson(['success' => 0]);
    }
}
