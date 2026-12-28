<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnidadesTest extends TestCase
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

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::table('departamentos')->insert([['id' => 1, 'nombre' => 'AUDITORIA'], ['id' => 2, 'nombre' => 'CONCEJO']]);
        DB::table('salidas')->insert(['id' => 1, 'id_tipoproyecto' => 1, 'fecha' => '2026-01-05', 'acta_id_departamento' => 1]);
    }

    public function test_solo_se_borra_la_unidad_sin_actas(): void
    {
        $html = $this->get('/admin/departamentos/tabla/index')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'borrar('));
        $this->assertStringContainsString('data-id="2"', $html);

        $this->postJson('/admin/departamentos/borrar', ['id' => 1])->assertJson(['success' => 3]);
        $this->postJson('/admin/departamentos/borrar', ['id' => 2])->assertJson(['success' => 1]);
        $this->postJson('/admin/departamentos/borrar', ['id' => 2])->assertJson(['success' => 2]);
        $this->assertSame([1], DB::table('departamentos')->pluck('id')->all());
    }
}
