<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Entradas;
use App\Models\EntradasDetalle;
use App\Models\Materiales;
use App\Models\ObjetoEspecifico;
use App\Models\SalidasDetalle;
use App\Models\TipoProyecto;
use App\Models\UnidadMedida;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class RepuestosController extends Controller
{

    public function index()
    {
        $lUnidad           = UnidadMedida::orderBy('nombre', 'ASC')->get();
        $lObjetoEspecifico = ObjetoEspecifico::with('cuenta')
            ->orderBy('nombre', 'ASC')->get();

        $totalMateriales = Materiales::count();

        return view('backend.admin.inventario.vistainventario',
            compact('lUnidad', 'lObjetoEspecifico', 'totalMateriales'));
    }

    public function tablaMateriales()
    {
        $lista = Materiales::with('objetoEspecifico')
            ->orderBy('nombre', 'ASC')
            ->get();

        // Medidas: id => nombre
        $medidas = UnidadMedida::pluck('nombre', 'id');

        // Entradas por material
        $entradasPorMaterial = DB::table('entradas_detalle')
            ->select('id_material', DB::raw('SUM(cantidad_inicial) as total'))
            ->groupBy('id_material')
            ->pluck('total', 'id_material');

        // Cuántas líneas de entrada tiene cada material
        $registrosPorMaterial = DB::table('entradas_detalle')
            ->select('id_material', DB::raw('COUNT(*) as total'))
            ->groupBy('id_material')
            ->pluck('total', 'id_material');

        // Salidas brutas por material
        $salidasPorMaterial = DB::table('salidas_detalle as sd')
            ->join('entradas_detalle as ed', 'ed.id', '=', 'sd.id_entrada_detalle')
            ->select('ed.id_material', DB::raw('SUM(sd.cantidad_salida) as total'))
            ->groupBy('ed.id_material')
            ->pluck('total', 'ed.id_material');

        // Reingresos por material
        $reingresosPorMaterial = DB::table('salidas_detalle_reingreso as r')
            ->join('salidas_detalle as sd', 'sd.id', '=', 'r.id_salida_detalle')
            ->join('entradas_detalle as ed', 'ed.id', '=', 'sd.id_entrada_detalle')
            ->select('ed.id_material', DB::raw('SUM(r.cantidad) as total'))
            ->groupBy('ed.id_material')
            ->pluck('total', 'ed.id_material');

        foreach ($lista as $item) {
            $item->medida = $medidas[$item->id_medida] ?? '';

            $entradas   = (int) ($entradasPorMaterial[$item->id] ?? 0);
            $reingresos = (int) ($reingresosPorMaterial[$item->id] ?? 0);

            // Salidas netas = salidas brutas - lo que volvió
            $salidas = (int) ($salidasPorMaterial[$item->id] ?? 0) - $reingresos;

            $item->entradas   = $entradas;
            $item->salidas    = $salidas;
            $item->reingresos = $reingresos; // por si quieres mostrarlo en la tabla
            $item->total      = $entradas - $salidas;
            $item->registros  = (int) ($registrosPorMaterial[$item->id] ?? 0);

            // Solo se puede editar o borrar si nunca tuvo entradas (salidas, reservas
            // y transferencias siempre dependen de una entrada)
            $item->sin_entradas = !$entradasPorMaterial->has($item->id);

            // Relación ya cargada con with()
            $item->objeto_especifico = $item->objetoEspecifico;
        }

        $totalMateriales = $lista->count();

        // Repetidos: mismo nombre, medida y marca (igual que valida errorMaterial)
        $grupos = $lista->groupBy(fn ($m) => $this->claveMaterial($m))
            ->filter(fn ($grupo) => $grupo->count() > 1);
        foreach ($grupos->values() as $numero => $grupo) {
            foreach ($grupo as $item) {
                $item->grupo_repetido = $numero + 1;
            }
        }
        $totalRepetidos = $grupos->count();

        return view('backend.admin.inventario.tablainventario', compact('lista', 'totalMateriales', 'totalRepetidos'));
    }

    public function nuevoMaterial(Request $request)
    {
        if ($error = $this->errorMaterial($request)) { return $error; }

        $dato = new Materiales();

        return $this->guardarMaterial($dato, $request);
    }

    public function editarMaterial(Request $request)
    {
        $dato = Materiales::find($request->integer('id'));
        if (!$dato) { return ['success' => 2, 'msg' => 'Material no encontrado']; }

        // La pantalla no ofrece editar los que ya tienen entradas; se valida también
        // aquí por si se registró una con la página abierta
        if (EntradasDetalle::where('id_material', $dato->id)->exists()) {
            return [
                'success' => 3,
                'msg'     => 'Este material ya tiene entradas registradas y no puede editarse.',
            ];
        }

        if ($error = $this->errorMaterial($request, $dato->id)) { return $error; }

        return $this->guardarMaterial($dato, $request);
    }

    private function guardarMaterial(Materiales $dato, Request $request): array
    {
        $dato->nombre           = trim($request->nombre);
        $dato->codigo           = trim((string) $request->codigo) ?: null;
        $dato->id_medida        = $request->unidad;
        $dato->id_objespecifico = $request->id_objespecifico;

        return $dato->save() ? ['success' => 1] : ['success' => 2];
    }

    // Datos obligatorios y que no exista otro igual (mismo nombre, medida y marca)
    private function errorMaterial(Request $request, ?int $idActual = null): ?array
    {
        $validar = Validator::make($request->all(), [
            'nombre'           => 'required|string|max:300',
            'codigo'           => 'nullable|string|max:100',
            'unidad'           => 'required|exists:unidadmedida,id',
            'id_objespecifico' => 'required|exists:objeto_especifico,id',
        ], [
            'nombre.required'           => 'Nombre es requerido',
            'nombre.max'                => 'Nombre máximo 300 caracteres',
            'codigo.max'                => 'Marca máximo 100 caracteres',
            'unidad.required'           => 'Unidad de medida es requerida',
            'unidad.exists'             => 'La unidad de medida ya no existe',
            'id_objespecifico.required' => 'Objeto específico es requerido',
            'id_objespecifico.exists'   => 'El objeto específico ya no existe',
        ]);

        if ($validar->fails()) { return ['success' => 0, 'msg' => $validar->errors()->first()]; }

        $repetido = Materiales::whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim($request->nombre))])
            ->whereRaw("LOWER(TRIM(COALESCE(codigo, ''))) = ?", [mb_strtolower(trim((string) $request->codigo))])
            ->where('id_medida', $request->unidad)
            ->when($idActual, fn ($q) => $q->where('id', '!=', $idActual))
            ->first();

        return $repetido
            ? ['success' => 0, 'msg' => 'Ya existe ese material con la misma medida y marca (ID ' . $repetido->id . ')']
            : null;
    }

    // Dos materiales con la misma clave son repetidos
    private function claveMaterial(Materiales $m): string
    {
        return mb_strtolower(trim($m->nombre)) . '|' . $m->id_medida . '|' . mb_strtolower(trim((string) $m->codigo));
    }

    /**
     * Junta materiales repetidos: las entradas de los que se quitan pasan al que se
     * conserva. Salidas, reservas, reingresos y transferencias dependen de la entrada,
     * así que la siguen sin cambios.
     */
    public function juntarMateriales(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'conservar' => 'required|integer',
            'quitar'    => 'required|array|min:1|max:50',
            'quitar.*'  => 'required|integer|distinct|different:conservar',
        ]);
        if ($validar->fails()) { return ['success' => 0, 'msg' => 'Elija el material que desea conservar']; }

        $conservar = (int) $request->conservar;
        $quitar    = array_map('intval', $request->quitar);

        return DB::transaction(function () use ($conservar, $quitar) {
            // Bloqueados en el mismo orden: nadie registra entradas con ellos mientras se juntan
            $materiales = Materiales::whereIn('id', [$conservar, ...$quitar])
                ->orderBy('id')->lockForUpdate()->get();

            if ($materiales->count() !== count($quitar) + 1) {
                return ['success' => 2, 'msg' => 'Alguno de los materiales ya no existe. Revise el listado de nuevo.'];
            }
            if ($materiales->map(fn ($m) => $this->claveMaterial($m))->unique()->count() !== 1) {
                return ['success' => 2, 'msg' => 'Los materiales ya no son iguales en nombre, medida y marca.'];
            }

            $lineas = EntradasDetalle::whereIn('id_material', $quitar)->orderBy('id')->lockForUpdate()->get(['id', 'id_material']);

            EntradasDetalle::whereIn('id', $lineas->pluck('id'))->update(['id_material' => $conservar]);
            Materiales::whereIn('id', $quitar)->delete();

            // Queda anotado qué se movió, por si alguna vez hay que revisarlo
            Log::info('Materiales repetidos juntados', [
                'usuario'   => Auth::id(),
                'conservar' => $conservar,
                'quitados'  => $materiales->where('id', '!=', $conservar)->map->getAttributes()->values()->all(),
                'lineas'    => $lineas->groupBy('id_material')->map->pluck('id')->all(),
            ]);

            return ['success' => 1];
        });
    }

    public function borrarMaterial(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required|integer']);
        if ($validar->fails()) { return ['success' => 0]; }

        $conRegistros = [
            'success' => 3,
            'msg'     => 'Este material ya tiene registros y no puede borrarse.',
        ];

        if (EntradasDetalle::where('id_material', $request->id)->exists()) {
            return $conRegistros;
        }

        try {
            $borrados = Materiales::where('id', $request->id)->delete();
        } catch (QueryException $e) {
            // 1451: la llave foránea lo impide (se registró una entrada justo antes de borrar)
            if (($e->errorInfo[1] ?? null) === 1451) {
                return $conRegistros;
            }
            throw $e;
        }

        return $borrados ? ['success' => 1] : ['success' => 2, 'msg' => 'Material no encontrado'];
    }



    //*******************************************************************

    public function indexRegistroEntrada(){

        $arrayProyecto = TipoProyecto::where('transferido', 0)
            ->orderBy('nombre')
            ->get();

        return view('backend.admin.repuestos.registros.vistaentradaregistro', compact('arrayProyecto'));
    }


    public function buscadorMaterial(Request $request){

        if($request->get('query')){
            $query = $request->get('query');
            $data = Materiales::where('nombre', 'LIKE', "%{$query}%")
                ->get();

            foreach ($data as $dd){
                if($info = UnidadMedida::where('id', $dd->id_medida)->first()){
                    $dd->medida = "- " . $info->nombre;
                }else{
                    $dd->medida = "";
                }
            }

            $output = '<ul class="dropdown-menu" style="display:block; position:relative;">';
            $tiene = true;
            foreach($data as $row){

                // si solo hay 1 fila, No mostrara el hr, salto de linea
                if(count($data) == 1){
                    if(!empty($row)){
                        $tiene = false;
                        $output .= '
                 <li onclick="modificarValor(this)" id="'.$row->id.'"><a href="#" style="margin-left: 3px">'.$row->nombre . '  ' .$row->medida .'</a></li>
                ';
                    }
                }

                else{
                    if(!empty($row)){
                        $tiene = false;
                        $output .= '
                 <li onclick="modificarValor(this)" id="'.$row->id.'"><a href="#" style="margin-left: 3px">'.$row->nombre . ' ' .$row->medida .'</a></li>
                   <hr>
                ';
                    }
                }
            }
            $output .= '</ul>';
            if($tiene){
                $output = '';
            }
            echo $output;
        }
    }

    // GUARDAR ENTRADAS
    public function guardarEntrada(Request $request)
    {
        $rules = [
            'fecha'     => 'required|date',
            'tipoproyecto' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ['success' => 0];
        }

        // ── Validar que el proyecto no esté cerrado ──
        $proyecto = Tipoproyecto::find($request->tipoproyecto);
        if (!$proyecto || $proyecto->transferido == 1) {
            return ['success' => 2]; // proyecto cerrado o no existe
        }

        // ── Validar el detalle (mismos límites que la pantalla) ──
        $datosContenedor = json_decode((string) $request->contenedorArray, true);

        if ($error = EntradasDetalle::errorEnFilas($datosContenedor)) {
            return ['success' => 3, 'msg' => $error];
        }

        DB::beginTransaction();

        try {
            // ── Cabecera ──
            $registro = new Entradas();
            $registro->id_tipoproyecto = $request->tipoproyecto;
            $registro->fecha = Carbon::parse($request->fecha);
            $registro->descripcion = $request->descripcion;
            $registro->factura = $request->lote;
            $registro->es_transferencia = 0;
            $registro->id_tipoproyecto_transferencia = null;
            $registro->save();

            // ── Detalle ──
            foreach ($datosContenedor as $fila) {
                $detalle = new EntradasDetalle();
                $detalle->id_entradas        = $registro->id;
                $detalle->id_material        = $fila['idMaterial'];
                $detalle->cantidad_inicial   = $fila['infoCantidad'];
                $detalle->precio             = $fila['infoPrecio'];
                $detalle->codigo             = $fila['infoCodigo'];
                $detalle->save();
            }

            DB::commit();
            return ['success' => 1];

        } catch (\Throwable $e) {
            Log::error('guardarEntrada: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }




}
