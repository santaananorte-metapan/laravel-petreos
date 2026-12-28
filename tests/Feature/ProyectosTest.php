<?php

namespace Tests\Feature;

use App\Models\TipoProyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProyectosTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    private function proyecto(string $nombre): int
    {
        return DB::table('tipoproyecto')->insertGetId(['nombre' => $nombre, 'transferido' => 0]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');
    }

    public function test_borra_proyecto_sin_registros(): void
    {
        $id = $this->proyecto('VACIO');

        $this->get('/admin/proyecto/index')->assertOk();
        $this->get('/admin/proyecto/tabla/index')->assertOk()->assertSee("confirmarBorrar($id,", false);
        $this->postJson('/admin/proyecto/borrar', ['id' => $id])->assertJson(['success' => 1]);
        $this->assertDatabaseMissing('tipoproyecto', ['id' => $id]);
        $this->postJson('/admin/proyecto/borrar', ['id' => $id])->assertJson(['success' => 2]);
        $this->postJson('/admin/proyecto/borrar')->assertJson(['success' => 2]);
    }

    public function test_no_borra_proyecto_con_registros(): void
    {
        // Solo interesa el campo del proyecto: las demás llaves pueden quedar sin resolver hasta el rollback
        DB::statement('PRAGMA defer_foreign_keys = ON');
        $otro = $this->proyecto('OTRO');

        foreach (TipoProyecto::REFERENCIAS as $tabla => $campos) {
            foreach ($campos as $campo) {
                $id = $this->proyecto("$tabla $campo");
                $fila = [];
                foreach (Schema::getColumns($tabla) as $c) {
                    if (!$c['nullable'] && !$c['auto_increment'] && $c['default'] === null) {
                        $fila[$c['name']] = str_starts_with($c['name'], 'id_tipoproyecto') ? $otro : 1;
                    }
                }
                DB::table($tabla)->insert([$campo => $id] + $fila);

                $this->get('/admin/proyecto/tabla/index')->assertOk()->assertDontSee("confirmarBorrar($id,", false);
                $this->postJson('/admin/proyecto/borrar', ['id' => $id])->assertJson(['success' => 3]);
                $this->assertDatabaseHas('tipoproyecto', ['id' => $id]);
            }
        }
    }
}
