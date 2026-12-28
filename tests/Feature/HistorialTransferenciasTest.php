<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistorialTransferenciasTest extends TestCase
{
    use RefreshDatabase;

    private const ACTA = [
        'acta_numero' => '001-2026', 'acta_referencia' => 'REF-1', 'acta_id_departamento' => '1',
        'acta_nombre_solic' => 'Ana', 'acta_cargo_solic' => 'Jefa', 'acta_observaciones' => 'Nota',
        'acta_tipo_destino' => 'Transferencia', 'firma_1' => 'Entrega', 'firma_2' => 'Recibe',
    ];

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
        // Llaves que no interesan aquí (materiales...): quedan sin resolver hasta el rollback
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');

        DB::table('tipoproyecto')->insert([
            ['id' => 1, 'nombre' => 'CERRADO', 'transferido' => 1, 'fecha_cierre' => '2026-01-10'],
            ['id' => 2, 'nombre' => 'VIGENTE', 'transferido' => 0, 'fecha_cierre' => null],
        ]);
        $this->insertar('entradas', ['id' => 1, 'id_tipoproyecto' => 1, 'fecha' => '2026-01-01']);
        $this->insertar('entradas_detalle', ['id' => 1, 'id_entradas' => 1, 'cantidad_inicial' => 10, 'nombre' => 'CLAVO']);
        foreach ([1, 2] as $id) {
            $this->insertar('reservas', ['id' => $id, 'id_entrada_detalle' => 1, 'id_tipoproyecto' => 1, 'cantidad' => 2, 'fecha_reserva' => '2026-01-11']);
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

    private function despachar(bool $esGrupo, string $tipo, array $extra = [])
    {
        $items = array_map(fn ($id) => ['idReserva' => $id, 'tipoDestino' => $tipo, 'idDestino' => $tipo === 'proyecto' ? 2 : null], [1, 2]);

        return $this->postJson('/admin/reservas/despachar', $extra + [
            'fecha' => '2026-01-12', 'despachos' => json_encode([['esGrupo' => $esGrupo, 'items' => $items]]),
        ])->assertJson(['success' => 10]);
    }

    private function eliminar(int $id)
    {
        return $this->postJson('/admin/historial/transferencias/eliminar', ['id' => $id]);
    }

    private function estado(): string
    {
        return collect(['transferencia', 'transferencia_detalle', 'salidas', 'salidas_detalle', 'entradas', 'entradas_detalle', 'reservas'])
            ->map(fn ($t) => DB::table($t)->orderBy('id')->get()->map(fn ($f) => collect($f)->except(['updated_at']))->toJson())->implode('|');
    }

    public function test_al_borrar_un_despacho_la_reserva_vuelve_a_pendiente(): void
    {
        $antes = $this->estado();

        foreach (['proyecto', 'general'] as $tipo) {
            $this->despachar(true, $tipo);
            $this->assertNotSame($antes, $this->estado());
            $this->eliminar(DB::table('transferencia')->max('id'))->assertJson(['success' => 1, 'reservas' => 2]);
            $this->assertSame($antes, $this->estado());
        }

        // Despachadas por separado: solo vuelve la de esa transferencia, y se puede despachar de nuevo
        $this->despachar(false, 'proyecto');
        $this->eliminar(DB::table('transferencia')->min('id'))->assertJson(['success' => 1, 'reservas' => 1]);
        $this->assertSame(1, DB::table('reservas')->where('despachado', 0)->count());
        $this->assertSame(1, DB::table('transferencia')->count());
    }

    public function test_no_borra_si_el_material_se_uso_o_el_destino_se_cerro(): void
    {
        $this->despachar(true, 'proyecto');
        $id   = DB::table('transferencia')->value('id');
        $lote = DB::table('entradas_detalle')->max('id');

        $this->insertar('salidas', ['id' => 90, 'id_tipoproyecto' => 2, 'fecha' => '2026-01-13']);
        $this->insertar('salidas_detalle', ['id' => 90, 'id_salida' => 90, 'id_entrada_detalle' => $lote, 'cantidad_salida' => 1]);
        $antes = $this->estado();
        $this->eliminar($id)->assertJson(['success' => 2]);
        $this->assertSame($antes, $this->estado());
        $this->get('/admin/historial/transferencias/tabla')->assertOk()->assertSee('ya fue usado o reservado')->assertDontSee('eliminar(', false);

        DB::table('salidas_detalle')->where('id', 90)->delete();
        DB::table('tipoproyecto')->where('id', 2)->update(['transferido' => 1]);
        $this->eliminar($id)->assertJson(['success' => 2]);
        $this->get('/admin/historial/transferencias/tabla')->assertOk()->assertSee('destino ya está cerrado');
    }

    public function test_no_borra_el_registro_de_un_cierre(): void
    {
        $this->insertar('transferencia', ['id' => 5, 'id_tipoproyecto' => 1, 'id_tipoproyecto_origen' => 1, 'id_salida' => null, 'id_entrada' => null, 'fecha' => '2026-01-10', 'tipo_salida' => 'snapshot', 'origen_registro' => 'normal']);
        $this->insertar('transferencia_detalle', ['id_transferencia' => 5, 'id_entrada_detalle' => 1, 'cantidad_sobrante' => 2, 'precio' => 1809.12]);
        $antes = $this->estado();

        $this->eliminar(5)->assertJson(['success' => 2]);
        $this->assertSame($antes, $this->estado());
        $this->get('/admin/historial/transferencias/tabla')->assertOk()->assertSee('$3,618.24')->assertDontSee('eliminar(', false);
        $this->postJson('/admin/historial/transferencias/detalle', ['id' => 5])->assertJsonPath('detalle.0.precio', 1809.12);
    }
}

