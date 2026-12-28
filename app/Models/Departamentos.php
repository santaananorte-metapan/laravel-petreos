<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Departamentos extends Model
{
    use HasFactory;
    protected $table = 'departamentos';
    public $timestamps = false;

    // Salidas cuya acta la tiene como unidad solicitante
    public function salidas()
    {
        return $this->hasMany(Salidas::class, 'acta_id_departamento');
    }
}
