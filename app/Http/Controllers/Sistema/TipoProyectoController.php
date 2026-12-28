<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Entradas;
use App\Models\HistorialEntradas;
use App\Models\HistorialSalidas;
use App\Models\HistorialTransferido;
use App\Models\TipoProyecto;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TipoProyectoController extends Controller
{

    public function index(){
        return view('backend.admin.tipoproyecto.vistatipoproyecto');
    }

    public function tablaProyectos(Request $request){
        $filtro = $request->get('filtro', 'vigente'); // por defecto vigentes

        if($filtro === 'cerrado'){
            $lista = TipoProyecto::where('transferido', 1)->orderBy('nombre', 'ASC')->get();
        } elseif($filtro === 'todos'){
            $lista = TipoProyecto::orderBy('nombre', 'ASC')->get();
        } else {
            $lista = TipoProyecto::where('transferido', 0)->orderBy('nombre', 'ASC')->get();
        }

        // proyectos sin nada registrado: muestran el botón Borrar
        $borrables = TipoProyecto::sinRegistros()->pluck('id')->flip();

        // totales para los botones del filtro
        $cerrados = TipoProyecto::where('transferido', 1)->count();
        $todos = TipoProyecto::count();
        $conteo = ['vigente' => $todos - $cerrados, 'cerrado' => $cerrados, 'todos' => $todos];

        return view('backend.admin.tipoproyecto.tablatipoproyecto', compact('lista', 'conteo', 'borrables'));
    }

    public function nuevoProyecto(Request $request){
        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        $dato = new TipoProyecto();
        $dato->nombre = $request->nombre;
        $dato->transferido = 0;
        $dato->fecha_cierre = null;

        if($dato->save()){
            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    /** 1: borrado, 2: no existe, 3: tiene registros */
    public function borrarProyecto(Request $request)
    {
        $proyecto = TipoProyecto::find($request->input('id'));

        if (!$proyecto) {
            return ['success' => 2];
        }

        try {
            // La condición va en el mismo DELETE, y las llaves foráneas cubren un registro simultáneo
            $borrados = TipoProyecto::whereKey($proyecto->id)->sinRegistros()->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $borrados = 0;
        }

        return ['success' => $borrados ? 1 : 3];
    }

    public function informacionProyecto(Request $request)
    {
        $regla = array(
            'id' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $proyecto = TipoProyecto::where('id', $request->id)->first();

        if (!$proyecto) {
            return ['success' => 2];
        }

        return [
            'success' => 1,
            'info'    => $proyecto,
        ];
    }

    public function editarProyecto(Request $request)
    {
        $regla = array(
            'id' => 'required',
            'nombre' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()) {
            return ['success' => 0];
        }

        $proyecto = TipoProyecto::where('id', $request->id)->first();

        if (!$proyecto) {
            return ['success' => 2];
        }

        $proyecto->update([
            'nombre' => $request->nombre
        ]);

        return ['success' => 1];
    }


}
