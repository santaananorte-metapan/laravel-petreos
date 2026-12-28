<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistorialReingresoTest extends TestCase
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
            $this->insertar('salidas', ['id' => $id, 'id_tipoproyecto' => $proyecto, 'fecha' => '2026-01-05', 'es_transferencia' => 0]);
            foreach ([$id, $id + 10] as $linea) {
                $this->insertar('salidas_detalle', ['id' => $linea, 'id_salida' => $id, 'id_entrada_detalle' => $id, 'cantidad_salida' => 2]);
            }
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
        return $this->postJson('/admin/historial/reingreso/' . $accion, $datos);
    }

    private function reingreso(int $id, int $linea, int $cantidad = 2): void
    {
        $this->insertar('salidas_detalle_reingreso', ['id' => $id, 'id_salida_detalle' => $linea, 'cantidad' => $cantidad, 'fecha' => '2026-01-08', 'justificacion' => 'sobrante', 'archivo' => null]);
    }

    public function test_el_listado_muestra_totales_y_bloquea_los_cerrados(): void
    {
        $this->reingreso(1, 1);
        $this->reingreso(2, 2);

        $this->get('/admin/historial/reingreso/tabla?proyecto=1&material=clav')->assertOk()
            ->assertSee('$5.00')->assertSee('$2.50')->assertSee('eliminar(this)', false)->assertDontSee('CERRADO');
        $this->get('/admin/historial/reingreso/tabla?proyecto=3')->assertOk()
            ->assertSee('forma parte del cierre')->assertDontSee('eliminar(this)', false)->assertDontSee('modalEditar(', false);
        $this->get('/admin/historial/reingreso/tabla?material=zzz')->assertOk()->assertSee('No se encontraron');
    }

    public function test_edita_y_rechaza_datos_invalidos_o_un_proyecto_cerrado(): void
    {
        $this->reingreso(1, 1);
        $this->reingreso(2, 2);
        $datos = ['id' => 1, 'fecha' => '2026-01-09', 'justificacion' => 'corregida'];

        foreach ([[['fecha' => 'x'], 0], [['justificacion' => 'abc'], 0], [['fecha' => '2026-01-04'], 4], [['fecha' => '2999-01-01'], 5], [['id' => 2], 3]] as [$cambio, $codigo]) {
            $this->assertNotEmpty($this->enviar('editar', $cambio + $datos)->assertJson(['success' => $codigo])->json('mensaje'));
        }
        $this->assertSame(0, DB::table('salidas_detalle_reingreso')->where('justificacion', 'corregida')->count());

        $this->enviar('editar', $datos)->assertJson(['success' => 1]);
        $this->assertSame('corregida', DB::table('salidas_detalle_reingreso')->where('id', 1)->value('justificacion'));
    }

    public function test_borra_solo_si_el_material_no_se_volvio_a_usar(): void
    {
        $this->reingreso(1, 1);
        $this->reingreso(2, 2);
        $this->enviar('eliminar', ['id' => 2])->assertJson(['success' => 2]); // proyecto cerrado

        // Lote de 10: salieron 4 y volvieron 2; esta salida se lleva las 8 que quedan
        $this->insertar('salidas', ['id' => 9, 'id_tipoproyecto' => 1, 'fecha' => '2026-01-09', 'es_transferencia' => 0]);
        $this->insertar('salidas_detalle', ['id' => 90, 'id_salida' => 9, 'id_entrada_detalle' => 1, 'cantidad_salida' => 8]);
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 2]);

        DB::table('salidas_detalle')->where('id', 90)->delete();
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 1]);
        $this->assertSame([2], DB::table('salidas_detalle_reingreso')->pluck('id')->all());
    }
}
