<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketClinicoDetalle extends Model
{
    protected $table = 'ticket_clinico_detalle';
    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio' => 'decimal:2',
        'descuento' => 'decimal:2',
        'participacion_hospital' => 'decimal:2',
        'participacion_profesional' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function ticket() { return $this->belongsTo(TicketClinico::class, 'ticket_id'); }
    public function servicio() { return $this->belongsTo(ServicioClinico::class, 'servicio_id'); }
    public function producto() { return $this->belongsTo(Producto::class, 'producto_id'); }
    public function profesional() { return $this->belongsTo(ProfesionalClinico::class, 'profesional_id'); }
}
