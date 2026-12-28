<?php

namespace App\Support;

use App\Models\InformacionGeneral;
use App\Models\ReporteFirma;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Firmas de los reportes PDF. El mismo HTML sirve para los PDF y para la vista previa
 * de Reportes → Firmas, así lo que se ve en pantalla es lo que se imprime.
 *
 * Los espacios van en píxeles y los tamaños de letra en puntos.
 */
class Firmas
{
    /** Límites de cada medida: [mínimo, máximo, etiqueta, ayuda] */
    public const MEDIDAS = [
        'observaciones' => [0, 300, 'Antes de Observaciones', 'Entre la tabla de materiales y el cuadro de observaciones.'],
        'antes'         => [0, 300, 'Antes de las firmas', 'Entre el contenido del reporte y la primera firma.'],
        'titulo_firma'  => [0, 150, 'Espacio para firmar', 'Entre el título, como "ELABORADO POR", y la línea de firma.'],
        'entre_lineas'  => [0, 80, 'Entre líneas', 'Entre FIRMA, NOMBRE y CARGO.'],
        'linea_texto'   => [0, 60, 'Antes del nombre', 'Entre la última línea y el nombre o cargo impreso.'],
        'entre_filas'   => [0, 250, 'Entre filas de firmas', 'Entre las firmas de arriba y las de abajo.'],
        'separacion'    => [0, 280, 'Entre columnas', 'Distancia entre la firma izquierda y la derecha.'],
        'tam_titulo'    => [5, 16, 'Título', ''],
        'tam_etiqueta'  => [5, 16, 'FIRMA / NOMBRE / CARGO', ''],
        'tam_texto'     => [5, 16, 'Nombre o cargo impreso', ''],
    ];

    /**
     * nombre, codigo, donde: lo que se muestra en la pantalla.
     * columnas: columnas de informacion_general donde ya se guardaban los nombres.
     * textos: 'fijo' se imprime tal cual; 'sugerido' es lo que propone la ventana del acta;
     *         'guardado' viene de cada documento y no se edita aquí.
     * ancho: ancho útil de la página en píxeles.
     */
    public static function reportes(): array
    {
        $bodega = 'ENCARGADO DE BODEGA DE PROYECTO O RESPONSABLE ASIGNADO';

        return [
            'terminado' => [
                'nombre' => 'Saldos de materiales sobrantes', 'codigo' => 'GEAD-002-REPO',
                'donde' => 'Inventario Proyecto', 'columnas' => ['s_nombre1', 's_nombre2'],
                'bloques' => [['ELABORADO POR:', ''], ['REVISADO POR:', '']],
                'medidas' => ['antes' => 30, 'titulo_firma' => self::pxGeneral(), 'entre_lineas' => 9, 'linea_texto' => 9, 'separacion' => 80,
                    'tam_titulo' => 9, 'tam_etiqueta' => 9, 'tam_texto' => 10],
                'linea' => 'debajo',
            ],
            'destino' => [
                'nombre' => 'Destino de sobrantes y Descriptivo', 'codigo' => 'GEAD-002-REPO y GEAD-003-REPO',
                'donde' => 'Inventario Proyecto', 'columnas' => ['d_nombre1', 'd_nombre2'],
                'bloques' => [['ELABORADO POR:', ''], ['REVISADO POR:', '']],
                'medidas' => ['antes' => self::pxGeneral(), 'titulo_firma' => 60, 'entre_lineas' => 9, 'linea_texto' => 9, 'separacion' => 80,
                    'tam_titulo' => 10, 'tam_etiqueta' => 9, 'tam_texto' => 7.5],
                'linea' => 'debajo',
            ],
            'cerrado' => [
                'nombre' => 'Informe de inventario físico de sobrantes', 'codigo' => 'GEAD-001-INFO',
                'donde' => 'Proyecto Cerrado', 'columnas' => ['c_nombre1', 'c_nombre2', 'c_nombre3'],
                'bloques' => [['ELABORADO POR:', ''], ['REVISADO POR:', ''], ['ES CONFORME:', '']],
                'medidas' => ['observaciones' => self::pxGeneral('px_observaciones'), 'antes' => intdiv(self::pxGeneral(), 2), 'titulo_firma' => 18, 'entre_lineas' => 20,
                    'linea_texto' => 20, 'entre_filas' => 35, 'separacion' => 40, 'tam_titulo' => 8.5, 'tam_etiqueta' => 8, 'tam_texto' => 7],
            ],
            'periodos' => [
                'nombre' => 'Movimientos por periodos', 'codigo' => '',
                'donde' => 'Por Periodos', 'columnas' => ['p_nombre1', 'p_nombre2'],
                'bloques' => [['ELABORADO POR:', ''], ['REVISADO POR:', '']], 'ancho' => 941, 'horizontal' => true,
                'medidas' => ['antes' => self::pxGeneral(), 'titulo_firma' => 30, 'entre_lineas' => 22, 'linea_texto' => 15, 'separacion' => 60,
                    'tam_titulo' => 9, 'tam_etiqueta' => 9, 'tam_texto' => 8],
            ],
            'form001' => [
                'nombre' => 'Formulario de reserva', 'codigo' => 'GEAD-001-FORM',
                'donde' => 'Transferencia Materiales, al reservar',
                'bloques' => [['ELABORADO POR:', 'SOLICITANTE'], ['ES CONFORME:', "[$bodega]"]],
                'medidas' => ['antes' => self::pxGeneral() - 32, 'titulo_firma' => 38, 'entre_lineas' => 30, 'linea_texto' => 28, 'entre_filas' => 100,
                    'separacion' => 60, 'tam_titulo' => 7.5, 'tam_etiqueta' => 7, 'tam_texto' => 6.5],
                'autorizado' => true,
            ],
            'form002' => [
                'nombre' => 'Solicitud de sobrantes para proyecto', 'codigo' => 'GEAD-002-FORM',
                'donde' => 'Transferencia Materiales, al transferir a un proyecto',
                'bloques' => [['ELABORADO POR:', 'RESPONSABLE DEL PROYECTO'], ['REVISADO POR:', '[SUPERVISOR DEL PROYECTO O JEFE O ENCARGADO SOLICITANTE]'],
                    ['AUTORIZADO POR:', 'ALCALDE MUNICIPAL', false], ['ES CONFORME:', "[$bodega]"]],
                'medidas' => ['antes' => self::pxGeneral(), 'titulo_firma' => 28, 'entre_lineas' => 34, 'linea_texto' => 26, 'entre_filas' => 190,
                    'separacion' => 48, 'tam_titulo' => 9, 'tam_etiqueta' => 7.5, 'tam_texto' => 7],
                'negrita' => true,
            ],
            'form003' => [
                'nombre' => 'Solicitud de sobrantes para salida general', 'codigo' => 'GEAD-003-FORM',
                'donde' => 'Transferencia Materiales, en salida general', 'textos' => 'sugerido',
                'bloques' => [['ELABORADO POR:', 'SOLICITANTE'], ['AUTORIZADO POR:', 'JEFE INMEDIATO'], ['ES CONFORME:', $bodega]],
                'medidas' => ['antes' => self::pxGeneral() - 38, 'titulo_firma' => 20, 'entre_lineas' => 26, 'linea_texto' => 24, 'entre_filas' => 40,
                    'separacion' => 50, 'tam_titulo' => 9, 'tam_etiqueta' => 8, 'tam_texto' => 8],
                'negrita' => true,
            ],
            'acta' => [
                'nombre' => 'Acta de recepción', 'codigo' => 'GEAD-002-ACTA',
                'donde' => 'Transferencia Materiales y Reservas pendientes', 'textos' => 'sugerido',
                'bloques' => [['ENTREGADO POR:', $bodega], ['RECIBIDO POR:', 'RESPONSABLE DEL PROYECTO O SOLICITANTE']],
                'medidas' => ['antes' => self::pxGeneral(), 'titulo_firma' => 18, 'entre_lineas' => 22, 'linea_texto' => 20, 'separacion' => 40,
                    'tam_titulo' => 7.5, 'tam_etiqueta' => 6.5, 'tam_texto' => 6.5],
                'negrita' => true,
            ],
            'acta_historial' => [
                'nombre' => 'Acta de recepción (reimpresa)', 'codigo' => 'GEAD-002-ACTA',
                'donde' => 'Historial de Transferencias', 'textos' => 'guardado',
                'bloques' => [['ENTREGADO POR:', 'NOMBRE GUARDADO EN EL ACTA'], ['RECIBIDO POR:', 'NOMBRE GUARDADO EN EL ACTA']],
                'medidas' => ['antes' => self::pxGeneral(), 'titulo_firma' => 32, 'entre_lineas' => 38, 'linea_texto' => 28, 'separacion' => 60,
                    'tam_titulo' => 11.5, 'tam_etiqueta' => 11.5, 'tam_texto' => 12],
            ],
            'talonario' => [
                'nombre' => 'Formulario de salida de bodega', 'codigo' => '',
                'donde' => 'Registro de Salidas e Historial de Salidas',
                'bloques' => [['ENCARGADO DE BODEGA', 'ENTREGA'], ['MAESTRO DE OBRA', 'RECIBE']],
                'medidas' => ['antes' => 80, 'separacion' => 220, 'tam_titulo' => 8, 'tam_texto' => 8],
                'solo_linea' => true, 'negrita' => true,
            ],
        ];
    }

    /** Valores con los que sale el reporte: lo guardado sobre los originales. */
    public static function configuracion(string $reporte): array
    {
        $config = self::original($reporte);

        try {
            $guardado = ReporteFirma::where('reporte', $reporte)->first()?->configuracion ?? [];
        } catch (QueryException $e) {
            // Sin la migración los reportes deben seguir saliendo con sus valores originales
            $guardado = [];
        }

        $config['medidas'] = array_merge($config['medidas'], array_intersect_key($guardado['medidas'] ?? [], $config['medidas']));
        $config['linea'] = $guardado['linea'] ?? $config['linea'];
        $config['salto'] = $guardado['salto'] ?? $config['salto'];
        foreach ($config['bloques'] as $i => $bloque) {
            $config['bloques'][$i]['titulo'] = $guardado['bloques'][$i]['titulo'] ?? $bloque['titulo'];
            // Los nombres con columna propia se leen de informacion_general
            if (!isset(self::reportes()[$reporte]['columnas'])) {
                $config['bloques'][$i]['texto'] = $guardado['bloques'][$i]['texto'] ?? $bloque['texto'];
            }
        }

        return $config;
    }

    public static function original(string $reporte): array
    {
        $def = self::reportes()[$reporte];
        $info = isset($def['columnas']) ? InformacionGeneral::find(1) : null;

        $bloques = [];
        foreach ($def['bloques'] as $i => $b) {
            $bloques[] = ['titulo' => $b[0], 'texto' => $info ? (string) $info->{$def['columnas'][$i]} : $b[1]];
        }

        return [
            'bloques' => $bloques,
            'medidas' => array_map(fn ($v) => max(0, $v), $def['medidas']),
            'linea'   => $def['linea'] ?? 'lado',
            'salto'   => false,
        ];
    }

    public static function guardar(string $reporte, array $config): void
    {
        $columnas = self::reportes()[$reporte]['columnas'] ?? null;

        DB::transaction(function () use ($reporte, $config, $columnas) {
            if ($columnas) {
                InformacionGeneral::where('id', 1)
                    ->update(array_combine($columnas, array_column($config['bloques'], 'texto')));
            }
            ReporteFirma::updateOrCreate(['reporte' => $reporte], ['configuracion' => $config]);
        });
    }

    /** Textos propuestos en las ventanas donde se llena el documento. */
    public static function textos(string $reporte): array
    {
        return array_column(self::configuracion($reporte)['bloques'], 'texto');
    }

    /**
     * HTML de las firmas.
     *
     * @param array|null $textos nombres propios del documento, en lugar de los configurados
     * @param array|null $config para la vista previa, valores aún sin guardar
     */
    public static function html(string $reporte, ?array $textos = null, ?array $config = null): string
    {
        $def = self::reportes()[$reporte];
        $config ??= self::configuracion($reporte);
        $m = $config['medidas'];

        $bloques = [];
        foreach ($config['bloques'] as $i => $b) {
            $bloques[] = [
                'titulo' => e($b['titulo']),
                'texto'  => e($textos === null ? $b['texto'] : ($textos[$i] ?? '')),
                'cargo'  => $def['bloques'][$i][2] ?? true,
            ];
        }

        // Con cierre aparte: el navegador no entiende <pagebreak /> y metería las firmas adentro
        $html = '';
        if ($config['salto']) {
            // El PDF ignora el margen de una tabla al inicio de la hoja: ahí el espacio va en un bloque
            $html = '<pagebreak></pagebreak>' . ($m['antes'] > 0
                ? "<div style='height:{$m['antes']}px; font-size:1pt; line-height:1px;'>&nbsp;</div>" : '');
            $m['antes'] = 0;
        }
        foreach (array_chunk($bloques, 2) as $n => $fila) {
            $margen = $n === 0 ? $m['antes'] : $m['entre_filas'];
            $html .= ($def['solo_linea'] ?? false)
                ? self::filaSoloLinea($fila, $m, $margen)
                : self::fila($fila, $m, $margen, $def, $config['linea']);
        }

        return $html . (($def['autorizado'] ?? false) ? self::filaAutorizado($m) : '');
    }

    private static function fila(array $fila, array $m, $margen, array $def, string $linea): string
    {
        $total = $def['ancho'] ?? 701;
        $debajo = $linea === 'debajo';
        $unico = count($fila) === 1;

        // Anchos en píxeles; la columna de FIRMA/NOMBRE/CARGO crece con su letra
        $bloque = ($total - $m['separacion']) / 2;
        $etiqueta = min($bloque * .45, $m['tam_etiqueta'] * 6.6 + 6);
        $lado = $unico ? ($total - $bloque) / 2 : 0;
        $anchos = $unico
            ? [$lado, $etiqueta, $bloque - $etiqueta, $lado]
            : [$etiqueta, $bloque - $etiqueta, $m['separacion'], $etiqueta, $bloque - $etiqueta];

        $columnas = count($anchos);
        // Une las celdas de cada bloque con las de separación
        $armar = function (array $celdas) use ($unico, $m) {
            if ($unico) return '<tr><td></td>' . $celdas[0] . '<td></td></tr>';
            return '<tr>' . $celdas[0] . '<td></td>' . $celdas[1] . '</tr>';
        };
        $espacio = fn ($px) => $px > 0
            ? "<tr><td colspan='{$columnas}' style='height:{$px}px; padding:0; font-size:1pt; line-height:1px;'></td></tr>" : '';
        $entera = fn (string $texto, $pt, bool $negrita, string $alineado) =>
            "<td colspan='2' style='padding:0; font-size:{$pt}pt; line-height:1.3; text-align:{$alineado}; vertical-align:top;"
            . ($negrita ? ' font-weight:bold;' : '') . "'>{$texto}</td>";
        $negrita = $def['negrita'] ?? false;

        // Primera fila vacía: fija los anchos en el PDF y en el navegador
        $html = "<table width='100%' autosize='1' style='width:100%; table-layout:fixed; border-collapse:collapse; page-break-inside:avoid;"
            . " font-family:Arial, sans-serif; margin-top:{$margen}px;'><tr>";
        foreach ($anchos as $a) {
            $pct = round($a * 100 / $total, 3);
            $html .= "<td width='{$pct}%' style='width:{$pct}%; height:0; padding:0; font-size:1pt; line-height:1px;'></td>";
        }
        $html .= '</tr>';

        $html .= $armar(array_map(fn ($b) => $entera($b['titulo'], $m['tam_titulo'], true, 'left'), $fila));
        $html .= $espacio($m['titulo_firma']);

        foreach (['FIRMA:', 'NOMBRE:', 'CARGO:'] as $i => $nombre) {
            if ($i > 0) $html .= $espacio($m['entre_lineas']);
            $borde = 'border-bottom:0.8px solid #000;';
            $base = "padding:0 0 3px 0; font-size:{$m['tam_etiqueta']}pt; line-height:1.3; vertical-align:bottom;";

            $html .= $armar(array_map(function ($b) use ($i, $nombre, $borde, $base, $debajo, $entera, $m, $negrita) {
                // Quien no lleva cargo (el alcalde) muestra ahí su texto
                if ($i === 2 && !$b['cargo']) return $entera($b['texto'], $m['tam_texto'], $negrita, 'center');
                if ($debajo) return "<td colspan='2' style='{$base}'>{$nombre}</td>";
                return "<td style='{$base} white-space:nowrap;'>{$nombre}</td><td style='{$base} {$borde}'>&nbsp;</td>";
            }, $fila));

            if ($debajo) {
                $html .= $armar(array_map(fn ($b) => $i === 2 && !$b['cargo'] ? "<td colspan='2'></td>"
                    : "<td colspan='2' style='height:12px; padding:0; font-size:1pt; line-height:1px; {$borde}'></td>", $fila));
            }
        }

        $html .= $espacio($m['linea_texto']);
        $html .= $armar(array_map(fn ($b) => $entera($b['cargo'] ? $b['texto'] : '', $m['tam_texto'], $negrita, 'center'), $fila));

        return $html . '</table>';
    }

    /** Talonario: una línea para firmar con el cargo debajo. */
    private static function filaSoloLinea(array $fila, array $m, $margen): string
    {
        // Dos líneas de 200 px, centradas en la hoja
        $linea = round(200 * 100 / 701, 3);
        $medio = round($m['separacion'] * 100 / 701, 3);
        $lado = (100 - 2 * $linea - $medio) / 2;
        $vacia = fn ($ancho) => "<td width='{$ancho}%' style='width:{$ancho}%; padding:0;'></td>";
        $celda = fn ($b) => "<td width='{$linea}%' style='width:{$linea}%; border-top:0.8px solid #000; padding:4px 0 0 0; text-align:center;"
            . " vertical-align:top; font-weight:bold; font-size:{$m['tam_titulo']}pt; line-height:1.3;'>{$b['titulo']}<br>"
            . "<span style='font-size:{$m['tam_texto']}pt;'>{$b['texto']}</span></td>";

        return "<table width='100%' autosize='1' style='width:100%; table-layout:fixed; border-collapse:collapse; page-break-inside:avoid;"
            . " font-family:Arial, sans-serif; margin-top:{$margen}px;'><tr>" . $vacia($lado) . $celda($fila[0])
            . $vacia($medio) . $celda($fila[1]) . $vacia($lado) . '</tr></table>';
    }

    /** Última línea del formulario de reserva. */
    private static function filaAutorizado(array $m): string
    {
        $base = "font-size:{$m['tam_etiqueta']}pt; line-height:1.3; padding:0 4px 3px 0; vertical-align:bottom;";
        $html = '';
        foreach ([['AUTORIZADO:', 14, 14], ['ACUERDO:', 11, 13], ['ACTA:', 8, 13], ['FECHA:', 9, 13]] as $i => [$texto, $e, $l]) {
            $borde = $i === 0 ? '' : ' border-bottom:0.8px solid #000;';
            $html .= "<td width='{$e}%' style='width:{$e}%; {$base} font-weight:bold; white-space:nowrap; text-align:" . ($i ? 'right' : 'left') . ";'>{$texto}</td>"
                . "<td width='{$l}%' style='width:{$l}%; {$base}{$borde}'>&nbsp;</td>";
        }

        return "<table width='100%' autosize='1' style='width:100%; table-layout:fixed; border-collapse:collapse; page-break-inside:avoid;"
            . " font-family:Arial, sans-serif; margin-top:{$m['entre_filas']}px;'><tr>{$html}<td width='5%' style='width:5%;'></td></tr></table>";
    }

    /** Distancia general que usaban todos los reportes antes de tener la suya. */
    private static function pxGeneral(string $columna = 'px_firmas'): int
    {
        static $valores = null;
        $valores ??= InformacionGeneral::find(1)?->only(['px_firmas', 'px_observaciones']) ?? [];

        return (int) ($valores[$columna] ?? 60);
    }
}
