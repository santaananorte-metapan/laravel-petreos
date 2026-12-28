<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaterialesExtrasTest extends TestCase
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
        $this->insertar('salidas', ['id' => 1, 'id_tipoproyecto' => 1, 'fecha' => '2026-01-12']);
        $this->insertar('salidas', ['id' => 2, 'id_tipoproyecto' => 3, 'fecha' => '2026-01-12']);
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

    private function extrasSalida(array $items, int $salida = 1)
    {
        return $this->postJson('/admin/historial/salidas/extras/guardar', [
            'id_salida' => $salida,
            'contenedorArray' => json_encode(array_map(fn ($i) => ['infoIdEntradaDeta' => (string) $i[0], 'infoCantidad' => $i[1]], $items)),
        ]);
    }

    private function extrasEntrada($filas, int $entrada = 1)
    {
        return $this->postJson('/admin/historial/entradas/extras/guardar', [
            'id_entrada' => $entrada, 'contenedorArray' => json_encode($filas),
        ]);
    }

    private function fila(array $cambios = []): array
    {
        return $cambios + ['idMaterial' => '1', 'infoCantidad' => '3', 'infoCodigo' => '', 'infoPrecio' => '1.2345'];
    }

    public function test_extras_de_salida_guarda_y_respeta_las_existencias(): void
    {
        $this->extrasSalida([[1, '4'], [1, '2']])->assertJson(['success' => 10]);
        $this->assertEquals([6], DB::table('salidas_detalle')->where('id_salida', 1)->pluck('cantidad_salida')->all());

        $this->extrasSalida([[1, '5']])->assertJson(['success' => 2, 'fila' => 1]);
        $this->extrasSalida([[1, '4']])->assertJson(['success' => 10]);
    }

    public function test_extras_de_salida_rechaza_datos_invalidos(): void
    {
        foreach (['-5', '0', '1.5', '', 'abc', null] as $cantidad) {
            $this->extrasSalida([[1, $cantidad]])->assertJson(['success' => 0]);
        }
        $this->extrasSalida([[1, '1'], [2, '1']])->assertJson(['success' => 0, 'mensaje' => 'Hay materiales que no pertenecen al proyecto de la salida']);
        $this->extrasSalida([[99, '1']])->assertJson(['success' => 0]);
        $this->extrasSalida([[2, '1']], 2)->assertJson(['success' => 0, 'mensaje' => 'El proyecto está cerrado']);
        $this->assertSame(0, DB::table('salidas_detalle')->count());
    }

    public function test_extras_de_entrada_guarda_y_rechaza_datos_invalidos(): void
    {
        foreach ([['infoCantidad' => '-5'], ['infoCantidad' => '0'], ['infoPrecio' => '-1'], ['infoPrecio' => '1.23456'], ['idMaterial' => '']] as $cambio) {
            $r = $this->extrasEntrada([$this->fila(), $this->fila($cambio)])->assertJson(['success' => 0]);
            $this->assertStringStartsWith('Fila #2: ', $r->json('mensaje'));
        }
        $this->extrasEntrada([])->assertJson(['success' => 0]);
        $this->extrasEntrada([$this->fila(['idMaterial' => '99'])])->assertJson(['success' => 0]);
        $this->extrasEntrada([$this->fila()], 2)->assertJson(['success' => 1]);
        $this->assertSame(2, DB::table('entradas_detalle')->count());

        $this->extrasEntrada([$this->fila(), $this->fila(['infoCodigo' => 'X'])])->assertJson(['success' => 2]);
        $this->assertSame([null, 'X'], DB::table('entradas_detalle')->where('id', '>', 2)->orderBy('id')->pluck('codigo')->all());
    }
}
