<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InformeProyectoCerradoTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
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

    public function test_solo_lista_proyectos_con_cierre_y_lo_que_sobro(): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');
        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();

        DB::table('tipoproyecto')->insert([
            ['id' => 1, 'nombre' => 'CON SOBRANTE', 'transferido' => 1, 'fecha_cierre' => '2026-01-10'],
            ['id' => 2, 'nombre' => 'VIGENTE QUE RECIBIO', 'transferido' => 0, 'fecha_cierre' => null],
            ['id' => 3, 'nombre' => 'SIN SOBRANTE', 'transferido' => 1, 'fecha_cierre' => '2026-01-11'],
        ]);
        // El proyecto 1 recibió una transferencia antes de cerrar: no cuenta como sobrante
        foreach ([[1, 1, 'proyecto'], [2, 1, 'snapshot'], [3, 2, 'proyecto'], [4, 3, 'snapshot']] as [$id, $proyecto, $tipo]) {
            $this->insertar('transferencia', ['id' => $id, 'id_tipoproyecto' => $proyecto, 'tipo_salida' => $tipo, 'fecha' => '2026-01-10']);
        }
        foreach ([[1, 7], [2, 7], [3, 8]] as [$id, $material]) {
            $this->insertar('entradas_detalle', ['id' => $id, 'id_material' => $material, 'nombre' => 'X']);
        }
        // Dos lotes del mismo material y uno de otro
        foreach ([[1, 1, 99], [2, 1, 4], [2, 2, 6], [2, 3, 1]] as [$transferencia, $lote, $cantidad]) {
            $this->insertar('transferencia_detalle', ['id_transferencia' => $transferencia, 'id_entrada_detalle' => $lote, 'cantidad_sobrante' => $cantidad, 'precio' => 2.5]);
        }

        $lista = $this->actingAs($u, 'admin')->get(route('reporte.proyecto.cerrado.index'))->assertOk()->viewData('proyectosCerrados');

        $this->assertSame([[1, 2, 27.5], [3, 0, 0.0]], $lista->map(fn ($p) => [$p->id, (int) $p->materiales, (float) $p->total])->all());
    }
}
