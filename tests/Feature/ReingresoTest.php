<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReingresoTest extends TestCase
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
        // 1: salida normal, 2: de un proyecto cerrado, 3: transferencia a otro proyecto
        foreach ([1 => [1, 0], 2 => [3, 0], 3 => [1, 1]] as $id => [$proyecto, $transferencia]) {
            $this->insertar('salidas', ['id' => $id, 'id_tipoproyecto' => $proyecto, 'es_transferencia' => $transferencia, 'fecha' => '2026-01-12']);
            $this->insertar('salidas_detalle', ['id' => $id, 'id_salida' => $id, 'id_entrada_detalle' => 1, 'cantidad_salida' => 3]);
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

    private function reingreso(array $cambios = [])
    {
        return $this->postJson('/admin/reingreso/nuevo', $cambios + [
            'id_salida_detalle' => 1, 'cantidad' => '2', 'fecha' => '2026-01-12', 'justificacion' => 'Sobrante',
        ]);
    }

    public function test_reingresa_por_partes_hasta_lo_que_salio(): void
    {
        Storage::fake('public');
        $this->reingreso(['archivo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertExactJson(['success' => 1]);
        Storage::disk('public')->assertExists(DB::table('salidas_detalle_reingreso')->value('archivo'));

        $this->reingreso()->assertJson(['success' => 0, 'mensaje' => 'Solo se pueden reingresar 1 unidades como máximo.']);
        $this->reingreso(['cantidad' => '1'])->assertJson(['success' => 1]);
        $this->assertEquals(3, DB::table('salidas_detalle_reingreso')->sum('cantidad'));

        $this->get('/admin/reingreso/tabla/1')->assertOk()->assertSee('Completo')->assertDontSee('modalReingreso(this)', false);
    }

    public function test_rechaza_reingresos_invalidos(): void
    {
        $casos = [
            ['cantidad' => '0'], ['cantidad' => '-1'], ['cantidad' => '1.5'], ['cantidad' => ''],
            ['fecha' => '2026-01-11'], ['fecha' => now()->addDays(3)->toDateString()], ['fecha' => 'x'],
            ['justificacion' => 'abc'], ['justificacion' => str_repeat('x', 1001)],
            ['id_salida_detalle' => 99], ['id_salida_detalle' => 2], ['id_salida_detalle' => 3],
            ['archivo' => UploadedFile::fake()->create('a.exe', 10)],
        ];
        foreach ($casos as $caso) {
            $r = $this->reingreso($caso)->assertJson(['success' => 0]);
            $this->assertNotEmpty($r->json('mensaje'));
        }
        $this->assertSame(0, DB::table('salidas_detalle_reingreso')->count());
    }

    public function test_la_tabla_omite_transferencias_y_proyectos_cerrados(): void
    {
        $html = $this->get('/admin/reingreso/tabla/1')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'modalReingreso(this)'));
        $this->get('/admin/reingreso/tabla/3')->assertOk()->assertSee('no tiene salidas de material');
    }
}
