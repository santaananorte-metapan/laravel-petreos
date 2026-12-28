<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporteFirma extends Model
{
    protected $table = 'reporte_firmas';
    protected $fillable = ['reporte', 'configuracion'];
    protected $casts = ['configuracion' => 'array'];
}
