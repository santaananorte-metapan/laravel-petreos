<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Support\Firmas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Reportes → Firmas: textos y espaciados de las firmas de cada reporte, con vista previa. */
class FirmasController extends Controller
{
    public function index()
    {
        $reportes = [];
        foreach (Firmas::reportes() as $clave => $def) {
            $reportes[$clave] = [
                'nombre'     => $def['nombre'],
                'codigo'     => $def['codigo'],
                'donde'      => $def['donde'],
                'textos'     => $def['textos'] ?? 'fijo',
                'personas'   => isset($def['columnas']),
                'solo_linea' => $def['solo_linea'] ?? false,
                'horizontal' => $def['horizontal'] ?? false,
                'actual'     => Firmas::configuracion($clave),
                'original'   => Firmas::original($clave),
            ];
        }

        return view('backend.admin.repuestos.reporte.vistafirmas', [
            'reportes' => $reportes,
            'medidas'  => Firmas::MEDIDAS,
        ]);
    }

    /** Firmas con los valores que se están editando, aún sin guardar. */
    public function vista(Request $request)
    {
        [$config, $error] = $this->leer($request);
        if ($error) return ['success' => 0, 'mensaje' => $error];

        return ['success' => 1, 'html' => $this->muestra($request->reporte, $config)];
    }

    public function pdf(Request $request)
    {
        // El formulario se abre en otra pestaña y manda la configuración como texto
        $request->merge((array) json_decode((string) $request->input('datos'), true));
        [$config, $error] = $this->leer($request);
        if ($error) return response($error, 422);

        $mpdf = new \Mpdf\Mpdf([
            'tempDir'     => sys_get_temp_dir(),
            'format'      => 'LETTER',
            'orientation' => (Firmas::reportes()[$request->reporte]['horizontal'] ?? false) ? 'L' : 'P',
        ]);
        $mpdf->SetTitle('Prueba de firmas');
        $mpdf->setFooter('Página {PAGENO} de {nb}');
        $mpdf->WriteHTML($this->muestra($request->reporte, $config), \Mpdf\HTMLParserMode::HTML_BODY);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="prueba-firmas.pdf"',
        ]);
    }

    public function guardar(Request $request)
    {
        [$config, $error] = $this->leer($request);
        if ($error) return ['success' => 0, 'mensaje' => $error];

        try {
            Firmas::guardar($request->reporte, $config);
            return ['success' => 1];
        } catch (\Throwable $e) {
            Log::error('Guardar firmas: ' . $e->getMessage());
            return ['success' => 99];
        }
    }

    /** @return array{0: ?array, 1: ?string} configuración validada o el motivo del rechazo */
    private function leer(Request $request): array
    {
        $reportes = Firmas::reportes();
        $def = is_string($request->reporte) ? ($reportes[$request->reporte] ?? null) : null;
        if (!$def) return [null, 'Seleccione un reporte'];

        $reglas = [
            'linea'            => ['required', Rule::in(['lado', 'debajo'])],
            'salto'            => ['required', 'boolean'],
            'bloques'          => ['required', 'array', 'size:' . count($def['bloques'])],
            'bloques.*.titulo' => ['required', 'string', 'max:60'],
            'bloques.*.texto'  => ['nullable', 'string', 'max:200'],
        ];
        $nombres = ['linea' => 'posición de la línea', 'salto' => 'salto de página', 'bloques' => 'firmas'];
        foreach (array_keys($def['bloques']) as $i) {
            $nombres["bloques.$i.titulo"] = 'título de la firma ' . ($i + 1);
            $nombres["bloques.$i.texto"] = 'texto de la firma ' . ($i + 1);
        }
        foreach (array_keys($def['medidas']) as $medida) {
            [$min, $max, $etiqueta] = Firmas::MEDIDAS[$medida];
            $reglas["medidas.$medida"] = ['required', 'numeric', "between:$min,$max"];
            $nombres["medidas.$medida"] = $etiqueta;
        }

        $validator = Validator::make($request->all(), $reglas, [
            'required' => 'Falta: :attribute',
            'max'      => 'Revise: :attribute (máximo :max caracteres)',
            'between'  => 'Revise: :attribute (entre :min y :max)',
            'boolean'  => 'Revise: :attribute',
            'numeric'  => 'Revise: :attribute (debe ser un número)',
        ], $nombres);
        if ($validator->fails()) return [null, $validator->errors()->first()];

        $bloques = [];
        foreach (array_keys($def['bloques']) as $i) {
            $bloques[] = [
                'titulo' => trim($request->input("bloques.$i.titulo")),
                'texto'  => trim((string) $request->input("bloques.$i.texto")),
            ];
        }
        $medidas = [];
        foreach (array_keys($def['medidas']) as $medida) {
            $valor = (float) $request->input("medidas.$medida");
            // Espacios en píxeles enteros; letras de medio en medio punto
            $medidas[$medida] = str_starts_with($medida, 'tam_') ? round($valor * 2) / 2 : (int) round($valor);
        }

        return [['bloques' => $bloques, 'medidas' => $medidas, 'linea' => $request->linea, 'salto' => $request->boolean('salto')], null];
    }

    /** Final de un reporte de ejemplo, con sus firmas. */
    private function muestra(string $reporte, array $config): string
    {
        $def = Firmas::reportes()[$reporte];
        $celda = 'border:0.8px solid #000; padding:4px; font-size:8pt; line-height:1.3;';
        $filas = '';
        foreach ([['CEMENTO GRIS', 'BOLSA', 12], ['ALAMBRE DE AMARRE', 'LIBRA', 30], ['CLAVO DE 2 1/2"', 'LIBRA', 8]] as [$nombre, $medida, $cantidad]) {
            $filas .= "<tr><td style='$celda'>" . e($nombre) . "</td><td style='$celda text-align:center;'>$medida</td><td style='$celda text-align:center;'>$cantidad</td></tr>";
        }
        $encabezado = $celda . ' font-weight:bold; background:#d9e1f2; text-align:center;';

        $html = "<div style='font-family:Arial, sans-serif; font-size:10pt; line-height:1.3; font-weight:bold; text-align:center;'>" . e(mb_strtoupper($def['nombre'])) . '</div>'
            . "<div style='font-family:Arial, sans-serif; font-size:8pt; line-height:1.3; text-align:center; color:#666;'>Contenido de ejemplo</div>"
            . "<table width='100%' style='width:100%; border-collapse:collapse; font-family:Arial, sans-serif; margin-top:14px;'>"
            . "<tr><td width='60%' style='$encabezado'>MATERIAL</td><td width='20%' style='$encabezado'>MEDIDA</td><td width='20%' style='$encabezado'>CANTIDAD</td></tr>$filas</table>";

        if ($reporte !== 'talonario') {
            $margen = $config['medidas']['observaciones'] ?? 20;
            $html .= "<table width='100%' style='width:100%; border-collapse:collapse; font-family:Arial, sans-serif; margin-top:{$margen}px;'>"
                . "<tr><td style='$celda font-weight:bold; background:#f2f4f8;'>OBSERVACIONES:</td></tr><tr><td style='$celda height:40px;'>&nbsp;</td></tr></table>";
        }

        return $html . Firmas::html($reporte, null, $config);
    }
}
