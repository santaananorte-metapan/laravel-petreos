<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class EntradasDetalle extends Model
{
    use HasFactory;
    protected $table = 'entradas_detalle';
    public $timestamps = false;

    protected $fillable = [
        'id_entradas',
        'id_material',
        'cantidad_inicial',
        'precio',
        'codigo'
    ];

    /**
     * Revisa las filas que envían Registro de Entradas y Materiales Extras.
     * Devuelve el mensaje del primer error, o null si todo está bien.
     */
    public static function errorEnFilas($filas): ?string
    {
        $validar = Validator::make(['filas' => $filas], [
            'filas'                => 'required|array',
            'filas.*'              => 'array',
            'filas.*.idMaterial'   => 'required|integer',
            'filas.*.infoCantidad' => 'required|integer|between:1,1000000',
            // La columna es decimal(10,4)
            'filas.*.infoPrecio'   => ['required', 'regex:/^\d{1,6}(\.\d{0,4})?$|^\.\d{1,4}$/'],
            'filas.*.infoCodigo'   => 'nullable|string|max:100',
        ]);

        if ($validar->fails()) {
            // "filas.2.infoPrecio" -> fila 3
            $partes = explode('.', $validar->errors()->keys()[0]);
            $campos = ['idMaterial' => 'el material', 'infoCantidad' => 'la cantidad', 'infoPrecio' => 'el precio', 'infoCodigo' => 'el detalle'];

            return isset($partes[2])
                ? 'Fila #' . ($partes[1] + 1) . ': revise ' . $campos[$partes[2]]
                : 'Agregue al menos un material';
        }

        $ids = array_unique(array_map('intval', array_column($filas, 'idMaterial')));

        return Materiales::whereIn('id', $ids)->count() === count($ids)
            ? null
            : 'Hay materiales que ya no existen en el catálogo';
    }

    public function material()
    {
        return $this->belongsTo(Materiales::class, 'id_material', 'id');
        // Ajusta 'id_material' según la FK real en entradas_detalle
    }

    public function entrada()
    {
        return $this->belongsTo(Entradas::class, 'id_entradas');
    }
}
