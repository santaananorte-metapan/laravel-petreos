<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistroEntradasTest extends TestCase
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

    private function entrada($filas, int $proyecto = 1)
    {
        return $this->postJson('/admin/entradas/guardar', [
            'fecha' => '2026-01-12', 'tipoproyecto' => $proyecto, 'descripcion' => 'D', 'lote' => 'F-1',
            'contenedorArray' => json_encode($filas),
        ]);
    }

    private function fila(array $cambios = []): array
    {
        return $cambios + ['idMaterial' => '1', 'infoCantidad' => '3', 'infoCodigo' => '', 'infoPrecio' => '1.2345'];
    }

    private function assertNadaGuardado(): void
    {
        $this->assertSame(2, DB::table('entradas')->count());
        $this->assertSame(2, DB::table('entradas_detalle')->count());
    }

    public function test_guarda_la_entrada_con_su_detalle(): void
    {
        $this->entrada([$this->fila(), $this->fila(['infoPrecio' => '0', 'infoCodigo' => 'X']), $this->fila(['infoPrecio' => '.5'])])
            ->assertExactJson(['success' => 1]);

        $entrada = DB::table('entradas')->orderByDesc('id')->first();
        $this->assertSame('F-1', $entrada->factura);
        $detalle = DB::table('entradas_detalle')->where('id_entradas', $entrada->id)->orderBy('id')->get();
        $this->assertEquals([1.2345, 0, 0.5], $detalle->pluck('precio')->all());
        $this->assertEquals([3, 3, 3], $detalle->pluck('cantidad_inicial')->all());
    }

    public function test_rechaza_filas_invalidas(): void
    {
        $casos = [
            'infoCantidad' => ['-5', '0', '1.5', '', 'abc', null, '1000001'],
            'infoPrecio'   => ['-1', '', 'abc', null, '1.23456', '1000000', '1e3'],
            'idMaterial'   => ['', 'abc', null],
            'infoCodigo'   => [str_repeat('x', 101)],
        ];
        foreach ($casos as $campo => $valores) {
            foreach ($valores as $valor) {
                $r = $this->entrada([$this->fila(), $this->fila([$campo => $valor])])->assertJson(['success' => 3]);
                $this->assertStringStartsWith('Fila #2: ', $r->json('msg'));
            }
        }
        $this->assertNadaGuardado();
    }

    public function test_rechaza_detalle_vacio_material_inexistente_y_proyecto_cerrado(): void
    {
        foreach ([[], null, 'x', ['x']] as $filas) {
            $this->entrada($filas)->assertJson(['success' => 3]);
        }
        $this->entrada([$this->fila(['idMaterial' => '99'])])->assertJson(['success' => 3]);
        $this->entrada([$this->fila()], 3)->assertJson(['success' => 2]);
        $this->assertNadaGuardado();
    }
}
