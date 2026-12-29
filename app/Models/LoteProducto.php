<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoteProducto extends Model
{
    use SoftDeletes;

    protected $table = 'lote_producto';
    protected $fillable = ['producto_id', 'sucursal_id', 'det_movcompra_id', 'unidadbase_id', 'codigo_lote', 'fecha_vencimiento', 'fecha_ingreso', 'cantidad_inicial', 'cantidad_disponible', 'situacion'];
    protected $casts = ['fecha_vencimiento' => 'date', 'fecha_ingreso' => 'date'];

    public function unidadbase()
    {
        return $this->belongsTo(Unidad::class, 'unidadbase_id', 'id');
    }
}
