<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Cuenta;
use App\Models\Departamentos;
use App\Models\Materiales;
use App\Models\ObjetoEspecifico;
use App\Models\Rubro;
use App\Models\UnidadMedida;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConfiguracionController extends Controller
{

    //********* UNIDAD DE MEDIDA **********************************************


    public function indexUnidadMedida(){
        return view('backend.admin.unidadmedida.vistaunidadmedida');
    }

    public function tablaUnidadMedida(){

        $lista = UnidadMedida::orderBy('nombre', 'ASC')->get();

        // Cuántos materiales usan cada medida: solo se edita o borra la que no usa ninguno
        $usos = Materiales::whereNotNull('id_medida')
            ->selectRaw('id_medida, COUNT(*) as total')
            ->groupBy('id_medida')
            ->pluck('total', 'id_medida');
        foreach ($lista as $dato) {
            $dato->total_materiales = (int) ($usos[$dato->id] ?? 0);
        }

        return view('backend.admin.unidadmedida.tablaunidadmedida', compact('lista'));
    }

    public function nuevaUnidadMedida(Request $request){

        if ($error = $this->errorUnidadMedida($request)) { return $error; }

        $dato = new UnidadMedida();
        $dato->nombre = trim($request->medida);

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }

    // Nombre obligatorio, de hasta 100 caracteres y sin repetir (sin distinguir mayúsculas)
    private function errorUnidadMedida(Request $request, ?int $idActual = null): ?array
    {
        $validar = Validator::make($request->all(), ['medida' => 'required|string|max:100'], [
            'medida.required' => 'Medida es requerida',
            'medida.string'   => 'Medida no es válida',
            'medida.max'      => 'Medida máximo 100 caracteres',
        ]);

        if ($validar->fails()) { return ['success' => 0, 'msg' => $validar->errors()->first()]; }

        $repetida = UnidadMedida::whereRaw('LOWER(nombre) = ?', [mb_strtolower(trim($request->medida))])
            ->when($idActual, fn ($q) => $q->where('id', '!=', $idActual))
            ->first();

        return $repetida ? ['success' => 0, 'msg' => 'Ya existe la unidad de medida "' . $repetida->nombre . '"'] : null;
    }

    public function borrarUnidadMedida(Request $request){

        $validar = Validator::make($request->all(), ['id' => 'required|integer']);

        if ($validar->fails()){ return ['success' => 0];}

        $enUso = [
            'success' => 3,
            'msg'     => 'Esta unidad de medida ya está asignada a uno o más materiales y no puede borrarse.',
        ];

        if (Materiales::where('id_medida', $request->id)->exists()) {
            return $enUso;
        }

        try {
            $borrados = UnidadMedida::where('id', $request->id)->delete();
        } catch (QueryException $e) {
            // 1451: la llave foránea lo impide (se asignó a un material justo antes de borrar)
            if (($e->errorInfo[1] ?? null) === 1451) {
                return $enUso;
            }
            throw $e;
        }

        return $borrados ? ['success' => 1] : ['success' => 2, 'msg' => 'Unidad de medida no encontrada'];
    }

    public function editarUnidadMedida(Request $request){

        $dato = UnidadMedida::find($request->integer('id'));

        if (!$dato) { return ['success' => 2, 'msg' => 'Unidad de medida no encontrada']; }

        if ($error = $this->errorUnidadMedida($request, $dato->id)) { return $error; }

        if (Materiales::where('id_medida', $dato->id)->exists()) {
            return ['success' => 3, 'msg' => 'No se puede editar: esta unidad de medida ya está asignada a uno o más materiales.'];
        }

        $dato->nombre = trim($request->medida);

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }


    //********* DEPARTAMENTOS **************************************************************


    public function indexDepartamentos(){
        return view('backend.admin.configuracion.departamentos.vistadepartamentos');
    }

    public function tablaDepartamentos(){

        $lista = Departamentos::withCount('salidas')->orderBy('nombre', 'ASC')->get();
        return view('backend.admin.configuracion.departamentos.tabladepartamentos', compact('lista'));
    }

    public function nuevaDepartamentos(Request $request){
        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        $dato = new Departamentos();
        $dato->nombre = $request->nombre;

        if($dato->save()){
            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    public function informacionDepartamentos(Request $request){
        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = Departamentos::where('id', $request->id)->first()){

            return ['success' => 1, 'info' => $lista];
        }else{
            return ['success' => 2];
        }
    }

    public function editarDepartamentos(Request $request){

        $regla = array(
            'id' => 'required',
            'nombre' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(Departamentos::where('id', $request->id)->first()){

            Departamentos::where('id', $request->id)->update([
                'nombre' => $request->nombre
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }








    //********* RUBRO **************************************************************

    public function borrarDepartamentos(Request $request)
    {
        return $this->borrarSinUso($request, Departamentos::class, 'salidas', 'Esta unidad ya aparece como solicitante en una o más actas y no puede borrarse.');
    }

    // Rubro, cuenta y objeto específico solo se borran si nada depende de ellos
    public function borrarRubro(Request $request)
    {
        return $this->borrarSinUso($request, Rubro::class, 'cuentas', 'Este rubro ya tiene cuentas y no puede borrarse.');
    }

    public function borrarCuenta(Request $request)
    {
        return $this->borrarSinUso($request, Cuenta::class, 'objetosEspecificos', 'Esta cuenta ya tiene objetos específicos y no puede borrarse.');
    }

    public function borrarObjetoEspecifico(Request $request)
    {
        return $this->borrarSinUso($request, ObjetoEspecifico::class, 'materiales', 'Este objeto específico ya está asignado a materiales y no puede borrarse.');
    }

    private function borrarSinUso(Request $request, string $modelo, string $relacion, string $mensaje): array
    {
        $validar = Validator::make($request->all(), ['id' => 'required|integer']);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = $modelo::find($request->id);

        if (!$dato) { return ['success' => 2, 'msg' => 'El registro ya no existe']; }

        $enUso = ['success' => 3, 'msg' => $mensaje];

        if ($dato->$relacion()->exists()) { return $enUso; }

        try {
            $dato->delete();
        } catch (QueryException $e) {
            // 1451: la llave foránea lo impide (se empezó a usar justo antes de borrar)
            if (($e->errorInfo[1] ?? null) === 1451) { return $enUso; }
            throw $e;
        }

        return ['success' => 1];
    }

    public function indexRubro(){
        return view('backend.admin.codigos.rubro.vistarubro');
    }

    public function tablaRubro(){

        $lista = Rubro::withCount('cuentas')->orderBy('nombre', 'ASC')->get();
        return view('backend.admin.codigos.rubro.tablarubro', compact('lista'));
    }

    public function nuevaRubro(Request $request){
        $regla = array(
            'codigo' => 'required',
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        $dato = new Rubro();
        $dato->nombre = $request->nombre;
        $dato->codigo = $request->codigo;

        if($dato->save()){
            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    public function informacionRubro(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = Rubro::find($request->id);

        if (!$dato) { return ['success' => 2]; }

        // Verifica si alguna cuenta de este rubro tiene objetos específicos con materiales
        $tieneMateriales = $dato->cuentas()
            ->whereHas('objetosEspecificos', function ($q) {
                $q->whereHas('materiales');
            })
            ->exists();

        return [
            'success'          => 1,
            'info'             => $dato,
            'tiene_materiales' => $tieneMateriales,
        ];
    }

    public function editarRubro(Request $request){

        $regla = array(
            'id' => 'required',
            'nombre' => 'required',
            'codigo' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(Rubro::where('id', $request->id)->first()){

            Rubro::where('id', $request->id)->update([
                'nombre' => $request->nombre,
                'codigo' => $request->codigo,
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    //*********************** CUENTA ****************************************************************


    // Cuentas de un rubro (?rubro=ID); sin rubro válido se vuelve al listado de rubros
    public function indexCuenta(Request $request)
    {
        $rubroActual = Rubro::find($request->integer('rubro'));
        if (!$rubroActual) { return redirect()->route('admin.rubro.index'); }

        $rubros = Rubro::orderBy('nombre', 'ASC')->get();
        return view('backend.admin.codigos.cuenta.vistacuenta', compact('rubros', 'rubroActual'));
    }

    public function tablaCuenta(Request $request)
    {
        $lista = Cuenta::withCount('objetosEspecificos')
            ->where('id_rubro', $request->integer('rubro'))
            ->orderBy('nombre', 'ASC')->get();
        return view('backend.admin.codigos.cuenta.tablacuenta', compact('lista'));
    }

    public function nuevaCuenta(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id_rubro' => 'required|exists:rubro,id',
            'nombre'   => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = new Cuenta();
        $dato->id_rubro = $request->id_rubro;
        $dato->codigo   = $request->codigo;
        $dato->nombre   = $request->nombre;

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }

    public function informacionCuenta(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = Cuenta::find($request->id);

        if (!$dato) { return ['success' => 2]; }

        // Verifica si algún objeto específico de esta cuenta tiene materiales
        $tieneMateriales = $dato->objetosEspecificos()
            ->whereHas('materiales')
            ->exists();

        return [
            'success'          => 1,
            'info'             => $dato,
            'tiene_materiales' => $tieneMateriales,
        ];
    }

    public function editarCuenta(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id'       => 'required',
            'id_rubro' => 'required|exists:rubro,id',
            'nombre'   => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = Cuenta::find($request->id);

        if (!$dato) { return ['success' => 2]; }

        $dato->id_rubro = $request->id_rubro;
        $dato->codigo   = $request->codigo;
        $dato->nombre   = $request->nombre;

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }


    // Objetos de una cuenta (?cuenta=ID); sin cuenta válida se vuelve al listado de rubros
    public function indexObjetoEspecifico(Request $request)
    {
        $cuentaActual = Cuenta::with('rubro')->find($request->integer('cuenta'));
        if (!$cuentaActual) { return redirect()->route('admin.rubro.index'); }

        // Cargamos cuentas con su rubro para el select
        $cuentas = Cuenta::with('rubro')->orderBy('nombre', 'ASC')->get();
        return view('backend.admin.codigos.objetoespecifico.vistaobjetoespecifico', compact('cuentas', 'cuentaActual'));
    }

    public function tablaObjetoEspecifico(Request $request)
    {
        $lista = ObjetoEspecifico::withCount('materiales')
            ->where('id_cuenta', $request->integer('cuenta'))
            ->orderBy('nombre', 'ASC')->get();
        return view('backend.admin.codigos.objetoespecifico.tablaobjetoespecifico', compact('lista'));
    }

    public function nuevaObjetoEspecifico(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id_cuenta' => 'required|exists:cuenta,id',
            'codigo'    => 'required',
            'nombre'    => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = new ObjetoEspecifico();
        $dato->id_cuenta = $request->id_cuenta;
        $dato->codigo    = $request->codigo;
        $dato->nombre    = $request->nombre;

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }

    public function informacionObjetoEspecifico(Request $request)
    {
        $obj = ObjetoEspecifico::with('cuenta.rubro')->find($request->id);

        if (!$obj) {
            return response()->json(['success' => 0]);
        }

        // Verificar si tiene materiales asignados
        $tieneMateriales = $obj->materiales()->exists(); // ajusta el nombre de la relación

        return response()->json([
            'success' => 1,
            'info' => [
                'id'            => $obj->id,
                'id_cuenta'     => $obj->id_cuenta,
                'codigo'        => $obj->codigo,
                'nombre'        => $obj->nombre,
            ],
            'tiene_materiales' => $tieneMateriales,
        ]);
    }

    public function editarObjetoEspecifico(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id'        => 'required',
            'id_cuenta' => 'required|exists:cuenta,id',
            'codigo'    => 'required',
            'nombre'    => 'required',
        ]);

        if ($validar->fails()) { return ['success' => 0]; }

        $dato = ObjetoEspecifico::find($request->id);
        if (!$dato) { return ['success' => 2]; }

        $dato->id_cuenta = $request->id_cuenta;
        $dato->codigo    = $request->codigo;
        $dato->nombre    = $request->nombre;

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }







}
