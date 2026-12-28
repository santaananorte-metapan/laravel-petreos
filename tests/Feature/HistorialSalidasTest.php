<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistorialSalidasTest extends TestCase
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
        return $this->postJson('/admin/historial/salidas/' . $accion, $datos);
    }

    private function estado(): array
    {
        return [DB::table('salidas')->get()->toJson(), DB::table('salidas_detalle')->get()->toJson()];
    }

    public function test_el_listado_filtra_y_muestra_el_total(): void
    {
        $this->get('/admin/historial/salidas/tabla?proyecto=1&material=clav')->assertOk()->assertSee('$10.00')->assertDontSee('CERRADO')->assertDontSee('Con reingreso');
        $this->get('/admin/historial/salidas/tabla?proyecto=3')->assertOk()->assertDontSee('eliminar(', false);
        $this->get('/admin/historial/salidas/tabla?material=zzz')->assertOk()->assertSee('No se encontraron');

        foreach ([1, 11] as $linea) {
            $this->insertar('salidas_detalle_reingreso', ['id_salida_detalle' => $linea, 'cantidad' => 1, 'fecha' => '2026-01-08']);
        }
        $this->get('/admin/historial/salidas/tabla?proyecto=1')->assertOk()->assertSee('Con reingreso')->assertSee('devueltas: 2.');
        $this->get('/admin/historial/salidas/tabla?proyecto=3')->assertOk()->assertDontSee('Con reingreso');
    }

    public function test_edita_la_salida_y_rechaza_datos_invalidos(): void
    {
        $this->insertar('salidas_detalle_reingreso', ['id_salida_detalle' => 1, 'cantidad' => 1, 'fecha' => '2026-01-08']);
        $antes = $this->estado();
        $datos = ['id' => 1, 'fecha' => '2026-01-06', 'descripcion' => 'nueva'];

        foreach ([['fecha' => ''], ['fecha' => 'x'], ['descripcion' => str_repeat('x', 801)]] as $cambio) {
            $this->assertNotEmpty($this->enviar('editar', $cambio + $datos)->assertJson(['success' => 0])->json('mensaje'));
        }
        $this->enviar('editar', ['fecha' => '2025-12-31'] + $datos)->assertJson(['success' => 2]);
        $this->enviar('editar', ['fecha' => '2026-01-09'] + $datos)->assertJson(['success' => 3]);
        $this->assertSame($antes, $this->estado());

        $this->enviar('editar', $datos)->assertJson(['success' => 1]);
        $this->assertSame('nueva', DB::table('salidas')->where('id', 1)->value('descripcion'));
    }

    public function test_un_proyecto_cerrado_no_se_edita_ni_se_borra(): void
    {
        $antes = $this->estado();
        $this->enviar('editar', ['id' => 2, 'fecha' => '2026-01-06'])->assertJson(['success' => 0]);
        $this->enviar('eliminar', ['id' => 2])->assertJson(['success' => 2]);
        $this->enviar('detalle/eliminar', ['id_salida' => 2, 'id_detalle' => 2])->assertJson(['success' => 2]);
        $this->assertSame($antes, $this->estado());
    }

    public function test_no_borra_materiales_de_una_reserva_ni_con_reingresos(): void
    {
        $borrar = fn($linea) => $this->enviar('detalle/eliminar', ['id_salida' => 1, 'id_detalle' => $linea]);

        $this->insertar('reservas', ['id' => 1, 'id_entrada_detalle' => 1, 'id_tipoproyecto' => 1, 'cantidad' => 2, 'fecha_reserva' => '2026-01-04', 'id_salida' => 1]);
        $borrar(1)->assertJson(['success' => 2]);
        DB::table('reservas')->delete();

        $this->insertar('salidas_detalle_reingreso', ['id_salida_detalle' => 1, 'cantidad' => 1, 'fecha' => '2026-01-08']);
        $borrar(1)->assertJson(['success' => 2]);
        $borrar(2)->assertJson(['success' => 0]); // es de otra salida
        $borrar(11)->assertJson(['success' => 1, 'salida_eliminada' => false]);

        DB::table('salidas_detalle_reingreso')->delete();
        $borrar(1)->assertJson(['success' => 1, 'salida_eliminada' => true]);
        $this->assertSame([2], DB::table('salidas')->pluck('id')->all());
    }

    public function test_borra_la_salida_completa_solo_sin_reingresos(): void
    {
        $this->insertar('salidas_detalle_reingreso', ['id_salida_detalle' => 11, 'cantidad' => 1, 'fecha' => '2026-01-08']);
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 2]);

        DB::table('salidas_detalle_reingreso')->delete();
        $this->enviar('eliminar', ['id' => 1])->assertJson(['success' => 1]);
        $this->assertSame([2, 12], DB::table('salidas_detalle')->orderBy('id')->pluck('id')->all());
        $this->assertSame([2], DB::table('salidas')->pluck('id')->all());
    }
}
