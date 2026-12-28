<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesUsuariosTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    private function usuario(string $usuario, string $rol): Usuario
    {
        $u = new Usuario();
        $u->forceFill(['nombre' => "Nombre $usuario", 'usuario' => $usuario, 'password' => 'x'])->save();

        return $u->assignRole($rol);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $permiso = Permission::create(['name' => 'sidebar.roles.y.permisos', 'description' => 'Ver roles', 'guard_name' => 'admin']);
        Role::create(['name' => 'admin', 'guard_name' => 'admin'])->givePermissionTo($permiso);
        Role::create(['name' => 'reportes', 'guard_name' => 'admin']);
    }

    public function test_pantallas_y_tablas(): void
    {
        $this->actingAs($this->usuario('jefe', 'admin'), 'admin');
        $rol = Role::findByName('admin', 'admin');

        $this->get('/admin/roles/index')->assertOk()->assertSee('Lista de roles');
        $this->get('/admin/roles/tabla')->assertOk()->assertSee('reportes');
        $this->get("/admin/roles/lista/permisos/$rol->id")->assertOk()->assertSee('Permisos asignados');
        $this->get("/admin/roles/permisos/tabla/$rol->id")->assertOk()->assertSee('Ver roles');
        $this->get('/admin/roles/lista/permisos/999')->assertNotFound();
        $this->get('/admin/roles/permisos/lista')->assertOk()->assertSee('Lista de permisos');
        $this->get('/admin/roles/permisos-todos/tabla')->assertOk()->assertSee('sidebar.roles.y.permisos');
        $this->get('/admin/permisos/index')->assertOk()->assertSee('modalUsuario');
        $this->get('/admin/permisos/tabla')->assertOk()->assertSee('Nombre jefe');
    }

    public function test_crear_editar_y_eliminar_usuario(): void
    {
        $jefe = $this->usuario('jefe', 'admin');
        $this->actingAs($jefe, 'admin');
        $rol = Role::findByName('reportes', 'admin')->id;

        $this->postJson('/admin/permisos/nuevo-usuario', ['nombre' => 'Ana', 'usuario' => 'ana', 'email' => 'ana@example.com', 'password' => '1234', 'rol' => $rol])->assertJson(['success' => 2]);
        $ana = Usuario::where('usuario', 'ana')->first();
        $this->postJson('/admin/permisos/editar-usuario', ['id' => $ana->id, 'nombre' => 'Ana B', 'usuario' => 'ana', 'email' => '', 'password' => '', 'rol' => $rol])->assertJson(['success' => 2]);
        $this->assertSame(['Ana B', null], [$ana->fresh()->nombre, $ana->fresh()->email]);

        $this->postJson('/admin/permisos/borrar-usuario', ['id' => $jefe->id])->assertJson(['success' => 3]);
        $this->postJson('/admin/permisos/borrar-usuario', ['id' => $ana->id])->assertJson(['success' => 1]);
        $this->assertNull($ana->fresh());
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $ana->id]);
    }

    public function test_sin_permiso_no_puede_eliminar_usuarios(): void
    {
        $jefe = $this->usuario('jefe', 'admin');
        $this->actingAs($this->usuario('rep', 'reportes'), 'admin');

        $this->postJson('/admin/permisos/borrar-usuario', ['id' => $jefe->id])->assertForbidden();
        $this->assertNotNull($jefe->fresh());
    }

    public function test_todas_las_rutas_exigen_el_permiso(): void
    {
        $this->actingAs($this->usuario('rep', 'reportes'), 'admin');
        $probadas = 0;

        foreach (Route::getRoutes() as $ruta) {
            if (! preg_match('#^admin/(roles|permisos)/#', $ruta->uri())) {
                continue;
            }
            $url = '/'.str_replace('{id}', '1', $ruta->uri());
            $this->json($ruta->methods()[0], $url)->assertForbidden();
            $probadas++;
        }

        $this->assertSame(18, $probadas);
        $this->get('/admin/editar-perfil/index')->assertOk();
    }
}
