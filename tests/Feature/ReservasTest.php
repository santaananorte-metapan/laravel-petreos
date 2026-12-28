<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReservasTest extends TestCase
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
        ]);
    }

    public function test_cada_salida_guarda_los_datos_del_acta(): void
    {
        foreach ([[true, 1], [false, 2]] as [$esGrupo, $salidas]) {
            foreach (['proyecto', 'general'] as $tipo) {
                DB::table('reservas')->update(['despachado' => 0]);
                $antes = DB::table('salidas')->max('id') ?? 0;

                $this->despachar($esGrupo, $tipo, self::ACTA)->assertJson(['success' => 10]);

                $nuevas = DB::table('salidas')->where('id', '>', $antes)->get();
                $this->assertCount($salidas, $nuevas);
                foreach ($nuevas as $s) {
                    $this->assertEquals(self::ACTA, array_intersect_key((array) $s, self::ACTA));
                }
            }
        }
    }

    public function test_historial_abre_el_acta_solo_si_hay_datos(): void
    {
        $this->despachar(true, 'proyecto')->assertJson(['success' => 10]);
        DB::table('reservas')->update(['despachado' => 0]);
        $this->despachar(true, 'proyecto', self::ACTA)->assertJson(['success' => 10]);
        [$sinActa, $conActa] = DB::table('transferencia')->orderBy('id')->pluck('id')->all();

        $url = '/admin/historial/transferencias/acta/pdf/';
        $this->get('/admin/historial/transferencias/tabla')->assertOk()
            ->assertSee($url . $conActa . '"', false)
            ->assertDontSee($url . $sinActa . '"', false);
        $this->get($url . $sinActa)->assertNotFound();
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_pdf_del_acta_de_una_reserva(): void
    {
        $this->despachar(true, 'proyecto', self::ACTA)->assertJson(['success' => 10]);
        $this->expectOutputRegex('/%PDF-/');
        $this->get('/admin/historial/transferencias/acta/pdf/' . DB::table('transferencia')->value('id'))->assertOk();
    }

    public function test_despacho_sin_acta_y_liberar_siguen_funcionando(): void
    {
        $this->despachar(true, 'proyecto')->assertJson(['success' => 10]);
        $this->assertNull(DB::table('salidas')->value('acta_numero'));

        DB::table('reservas')->update(['despachado' => 0]);
        $this->despachar(true, 'liberar')->assertJson(['success' => 10]);
        $this->assertSame(1, DB::table('salidas')->count());
    }
}
