<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PacienteClinico extends Model
{
    use SoftDeletes;

    protected $table = 'paciente_clinico';
    protected $guarded = ['id', 'created_at', 'updated_at', 'deleted_at'];
    protected $casts = ['fecha_nacimiento' => 'date', 'acepta_notificaciones' => 'boolean', 'acepta_notificaciones_at' => 'datetime'];

    protected static function booted(): void
    {
        static::created(function (self $patient) {
            if (!$patient->codigo_historia) {
                $patient->forceFill(['codigo_historia' => 'P'.str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    public function citas()
    {
        return $this->hasMany(CitaClinica::class, 'paciente_id');
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function atencionesClinicas()
    {
        return $this->hasMany(AtencionClinica::class, 'paciente_id');
    }
}
