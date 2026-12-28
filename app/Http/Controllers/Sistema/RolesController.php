<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{
    public function index(){
        return view('backend.admin.rolesypermisos.roles');
    }

    public function tablaRoles(){
        // Con la cantidad de permisos y de usuarios de cada rol
        $roles = Role::withCount(['permissions', 'users'])->orderBy('id')->get();
        return view('backend.admin.rolesypermisos.tabla.tablaroles', compact('roles'));
    }

    public function vistaPermisos($id){
        // rol que se está editando (404 si no existe)
        $rol = Role::where('id', $id)->firstOrFail();

        // todos los permisos que existen, para el selector de "Agregar permiso"
        $permisos = Permission::orderBy('name')->get(['id', 'name', 'description']);

        return view('backend.admin.rolesypermisos.rolespermisos', compact('id', 'rol', 'permisos'));
    }

    public function tablaRolesPermisos($id)
    {
        // Validar que el ID sea válido antes de buscar
        $role = Role::findById($id, 'admin'); // o el guard correcto

        if (!$role) {
            abort(404, 'Rol no encontrado');
        }

        $permisos = $role->permissions()->orderBy('id')->get(['id', 'name', 'description']);

        return view('backend.admin.rolesypermisos.tabla.tablarolespermisos', compact('permisos'));
    }

    public function borrarPermiso(Request $request){

        $permission = Permission::findById($request->idpermiso, 'admin');
        $role = Role::findById($request->idrol, 'admin');

        $role->revokePermissionTo($permission);

        return ['success' => 1];
    }

    public function agregarPermiso(Request $request){

        $role = Role::findById($request->idrol, 'admin');
        $permission = Permission::findById($request->idpermiso, 'admin');

        $role->givePermissionTo($permission);

        return ['success' => 1];
    }

    public function listaTodosPermisos(){
        return view('backend.admin.rolesypermisos.listapermisos');
    }

    public function tablaTodosPermisos(){

        // Con la cantidad de roles que tienen cada permiso
        $permisos = Permission::withCount('roles')->orderBy('id')->get();
        return view('backend.admin.rolesypermisos.tabla.tablalistapermisos', compact('permisos'));
    }

    public function borrarRolGlobal(Request $request){

        $role = Role::findById($request->idrol, 'admin');

        $role->delete();

        return ['success' => 1];
    }
}
