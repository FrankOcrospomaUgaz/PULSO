<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AtencionClinica extends Model
{
    use SoftDeletes;

    protected $table = 'atencion_clinica';
    protected $guarded = ['id', 'created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'atendido_at' => 'datetime',
        'temperatura' => 'decimal:2',
        'peso' => 'decimal:2',
        'talla' => 'decimal:2',
        'proxima_atencion_at' => 'datetime',
    ];

    public function paciente() { return $this->belongsTo(PacienteClinico::class, 'paciente_id'); }
    public function profesional() { return $this->belongsTo(ProfesionalClinico::class, 'profesional_id'); }
    public function servicio() { return $this->belongsTo(ServicioClinico::class, 'servicio_id'); }
    public function cita() { return $this->belongsTo(CitaClinica::class, 'cita_id'); }
    public function ticket() { return $this->belongsTo(TicketClinico::class, 'ticket_id'); }
    public function usuario() { return $this->belongsTo(User::class, 'usuario_id'); }
}
