<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TicketClinico extends Model
{
    use SoftDeletes;

    protected $table = 'ticket_clinico';
    protected $guarded = ['id', 'created_at', 'updated_at', 'deleted_at'];
    protected $casts = [
        'fecha' => 'date',
        'fecha_atencion' => 'date',
        'editar_reparticion' => 'boolean',
        'total' => 'decimal:2',
    ];

    public function sucursal() { return $this->belongsTo(Sucursal::class, 'sucursal_id'); }
    public function paciente() { return $this->belongsTo(PacienteClinico::class, 'paciente_id'); }
    public function usuario() { return $this->belongsTo(User::class, 'usuario_id'); }
    public function detalles() { return $this->hasMany(TicketClinicoDetalle::class, 'ticket_id'); }
    public function venta() { return $this->belongsTo(Movventum::class, 'movventa_id'); }
    public function cita() { return $this->belongsTo(CitaClinica::class, 'cita_id'); }
    public function atencionClinica() { return $this->hasOne(AtencionClinica::class, 'ticket_id'); }
}
