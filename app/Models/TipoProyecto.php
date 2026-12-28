<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoProyecto extends Model
{
    use HasFactory;
    protected $table = 'tipoproyecto';
    public $timestamps = false;

    protected $casts = [
        'transferido' => 'boolean',
    ];

    protected $fillable = ['nombre'];

    /** Todos los campos que apuntan a un proyecto. */
    public const REFERENCIAS = [
        'entradas'      => ['id_tipoproyecto', 'id_tipoproyecto_transferencia'],
        'salidas'       => ['id_tipoproyecto', 'id_tipoproyecto_transferencia'],
        'transferencia' => ['id_tipoproyecto', 'id_tipoproyecto_origen'],
        'reservas'      => ['id_tipoproyecto', 'id_tipoproyecto_destino'],
    ];

    /** Proyectos sin entradas, salidas, transferencias ni reservas: los únicos que se pueden borrar. */
    public function scopeSinRegistros($query)
    {
        foreach (self::REFERENCIAS as $tabla => $campos) {
            foreach ($campos as $campo) {
                $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from($tabla)
                    ->whereColumn("$tabla.$campo", 'tipoproyecto.id'));
            }
        }

        return $query;
    }


    public function transferencia()
    {
        return $this->hasMany(Transferencia::class, 'id_tipoproyecto');
    }
    public function entradas()
    {
        return $this->hasMany(Entradas::class, 'id_tipoproyecto');
    }

}
