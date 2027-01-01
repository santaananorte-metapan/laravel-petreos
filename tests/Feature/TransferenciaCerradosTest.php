<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransferenciaCerradosTest extends TestCase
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
            ['id' => 1, 'nombre' => 'CERRADO', 'transferido' => 1, 'fecha_cierre' => '2026-01-10'],
            ['id' => 2, 'nombre' => 'VIGENTE', 'transferido' => 0, 'fecha_cierre' => null],
            ['id' => 3, 'nombre' => 'OTRO CERRADO', 'transferido' => 1, 'fecha_cierre' => '2026-01-10'],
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

    private function mover(string $tipo, array $items)
    {
        $url = $tipo === 'reserva' ? '/admin/reservas/crear' : '/admin/transferencia/material/xproyecto';

        return $this->postJson($url, [
            'fecha' => '2026-01-12', 'proyecto_cerrado' => 1, 'proyecto_destino' => 2, 'tipo_destino' => $tipo,
            'contenedorArray' => json_encode(array_map(fn ($i) => ['infoIdEntradaDeta' => (string) $i[0], 'infoCantidad' => $i[1]], $items)),
        ]);
    }

    private function assertNadaGuardado(): void
    {
        foreach (['salidas', 'salidas_detalle', 'transferencia', 'reservas'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), $tabla);
        }
        $this->assertSame(2, DB::table('entradas')->count());
    }

    public function test_transferir_copia_el_codigo_y_descuenta(): void
    {
        $this->mover('proyecto', [[1, '4']])->assertJson(['success' => 10]);

        $nuevo = DB::table('entradas_detalle')->orderByDesc('id')->first();
        $this->assertSame('COD-1', $nuevo->codigo);
        $this->assertEquals(4, $nuevo->cantidad_inicial);
        $this->mover('general', [[1, '7']])->assertJson(['success' => 3, 'disponible' => 6]);
        $this->mover('general', [[1, '6']])->assertJson(['success' => 10]);
    }

    public function test_rechaza_cantidades_invalidas(): void
    {
        foreach (['proyecto', 'general', 'reserva'] as $tipo) {
            foreach (['-5', '0', '1.5', '', 'abc', null] as $cantidad) {
                $this->mover($tipo, [[1, $cantidad]])->assertJson(['success' => 0]);
            }
        }
        $this->assertNadaGuardado();
    }

    public function test_rechaza_lotes_de_otro_proyecto_o_inexistentes(): void
    {
        foreach (['proyecto', 'general', 'reserva'] as $tipo) {
            $this->mover($tipo, [[1, '1'], [2, '1']])->assertJson(['success' => 2]);
            $this->mover($tipo, [[99, '1']])->assertJson(['success' => 2]);
        }
        $this->assertNadaGuardado();
    }

    public function test_el_mismo_lote_repetido_no_supera_el_stock(): void
    {
        foreach (['proyecto', 'general', 'reserva'] as $tipo) {
            $this->mover($tipo, [[1, '6'], [1, '6']])->assertJson(['success' => 3]);
        }
        $this->assertNadaGuardado();
    }

    public function test_rechaza_un_tipo_de_movimiento_desconocido(): void
    {
        $this->mover('otro', [[1, '1']])->assertJson(['success' => 0]);
        $this->assertNadaGuardado();
    }

    public function test_la_lista_solo_trae_proyectos_con_material(): void
    {
        $materiales = fn () => $this->get('/admin/transferencia/material/proyectoscerrados')->assertOk()
            ->viewData('proyectosCerrados')->pluck('materiales_libres', 'id');

        $id = DB::table('entradas')->where('id', DB::table('entradas_detalle')->where('id', 1)->value('id_entradas'))->value('id_tipoproyecto');
        $this->assertSame(1, $materiales()[$id]);
        $this->mover('general', [[1, '10']])->assertJson(['success' => 10]);
        $this->assertFalse($materiales()->has($id));
    }
}
