<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Support\Firmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FirmasTest extends TestCase
{
    use RefreshDatabase;

    private bool $permiso = true;

    protected function setUp(): void
    {
        parent::setUp();
        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');
        Gate::before(fn () => $this->permiso);

        DB::table('informacion_general')->delete();
        DB::table('informacion_general')->insert(['id' => 1, 'px_firmas' => 100, 'px_observaciones' => 60, 's_nombre1' => 'WALTER', 's_nombre2' => 'REYES']);
    }

    private function datos(string $reporte, array $cambios = []): array
    {
        return array_replace_recursive(['reporte' => $reporte], Firmas::configuracion($reporte), $cambios);
    }

    public function test_todos_los_reportes_tienen_vista_previa_y_pdf(): void
    {
        $this->get('/admin/reporte/firmas')->assertOk()->assertSee('Vista previa');
        foreach (Firmas::reportes() as $clave => $def) {
            $html = $this->postJson('/admin/reporte/firmas/vista', $this->datos($clave))->assertJson(['success' => 1])->json('html');
            foreach ($def['bloques'] as $b) $this->assertStringContainsString($b[0], $html);
        }
        $pdf = $this->post('/admin/reporte/firmas/pdf', ['datos' => json_encode($this->datos('form002'))])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_guardar_cambia_solo_ese_reporte(): void
    {
        $antes = Firmas::html('destino');
        $this->postJson('/admin/reporte/firmas/guardar', $this->datos('terminado', [
            'bloques' => [['titulo' => 'HECHO POR:', 'texto' => 'NUEVO <b>NOMBRE</b>']], 'medidas' => ['titulo_firma' => 77, 'tam_texto' => 11.5],
        ]))->assertJson(['success' => 1]);

        $html = Firmas::html('terminado');
        $this->assertStringContainsString('HECHO POR:', $html);
        $this->assertStringContainsString('height:77px', $html);
        $this->assertStringContainsString('font-size:11.5pt', $html);
        $this->assertStringContainsString('NUEVO &lt;b&gt;NOMBRE&lt;/b&gt;', $html);
        $this->assertSame($antes, Firmas::html('destino'));

        // El nombre es el mismo que se edita en la pantalla del reporte
        $this->assertDatabaseHas('informacion_general', ['s_nombre1' => 'NUEVO <b>NOMBRE</b>', 's_nombre2' => 'REYES']);
        DB::table('informacion_general')->update(['s_nombre1' => 'OTRO']);
        $this->assertStringContainsString('OTRO', Firmas::html('terminado'));
    }

    public function test_salto_de_pagina(): void
    {
        $paginas = fn (array $datos) => preg_match_all('~/Type /Page\b(?!s)~',
            $this->post('/admin/reporte/firmas/pdf', ['datos' => json_encode($datos)])->assertOk()->getContent());

        foreach (['acta', 'periodos', 'talonario'] as $clave) {
            $this->assertSame(1, $paginas($this->datos($clave)), $clave);
            $this->assertSame(2, $paginas($this->datos($clave, ['salto' => true])), $clave);
        }

        $this->postJson('/admin/reporte/firmas/guardar', $this->datos('acta', ['salto' => true]))->assertJson(['success' => 1]);
        $this->assertStringStartsWith('<pagebreak>', Firmas::html('acta', ['A', 'B']));
        $this->assertStringNotContainsString('pagebreak', Firmas::html('periodos'));
    }

    public function test_el_acta_usa_los_nombres_del_documento(): void
    {
        $this->postJson('/admin/reporte/firmas/guardar', $this->datos('acta', ['bloques' => [['texto' => 'BODEGA']]]))->assertJson(['success' => 1]);
        $this->assertSame('BODEGA', Firmas::textos('acta')[0]);

        $html = Firmas::html('acta', ['JUAN', 'PEDRO']);
        $this->assertStringContainsString('JUAN', $html);
        $this->assertStringNotContainsString('BODEGA', $html);
    }

    public function test_rechaza_datos_invalidos_y_a_quien_no_ve_reportes(): void
    {
        $url = '/admin/reporte/firmas/guardar';
        $this->postJson($url, ['reporte' => 'nada'])->assertJson(['success' => 0]);
        $this->postJson($url, $this->datos('acta', ['medidas' => ['antes' => 999]]))->assertJson(['success' => 0, 'mensaje' => 'Revise: Antes de las firmas (entre 0 y 300)']);
        $this->postJson($url, $this->datos('acta', ['bloques' => [['titulo' => '']]]))->assertJson(['success' => 0]);
        $this->postJson($url, $this->datos('acta', ['linea' => 'x']))->assertJson(['success' => 0]);
        $this->assertDatabaseCount('reporte_firmas', 0);

        $this->permiso = false;
        $this->postJson($url, $this->datos('acta'))->assertForbidden();
    }

    public function test_sin_la_tabla_los_reportes_siguen_saliendo(): void
    {
        Schema::drop('reporte_firmas');
        $this->assertStringContainsString('ELABORADO POR:', Firmas::html('terminado'));
    }
}
