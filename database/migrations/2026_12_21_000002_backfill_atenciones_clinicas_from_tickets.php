<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ticket_clinico as t')
            ->whereNull('t.deleted_at')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('ticket_clinico_detalle as d')
                    ->whereColumn('d.ticket_id', 't.id')->whereNotNull('d.servicio_id');
            })
            ->orderBy('t.id')
            ->get()
            ->each(function ($ticket) {
                $detail = DB::table('ticket_clinico_detalle')
                    ->where('ticket_id', $ticket->id)->whereNotNull('servicio_id')->orderBy('id')->first();
                if (!$detail) return;

                DB::table('atencion_clinica')->insertOrIgnore([
                    'sucursal_id' => $ticket->sucursal_id,
                    'paciente_id' => $ticket->paciente_id,
                    'profesional_id' => $detail->profesional_id,
                    'servicio_id' => $detail->servicio_id,
                    'cita_id' => $ticket->cita_id,
                    'ticket_id' => $ticket->id,
                    'usuario_id' => $ticket->usuario_id,
                    'atendido_at' => $ticket->created_at ?? ($ticket->fecha_atencion.' 12:00:00'),
                    'created_at' => $ticket->created_at ?? now(),
                    'updated_at' => $ticket->updated_at ?? now(),
                ]);
            });
    }

    public function down(): void
    {
        // The backfilled rows are clinical timeline records; preserve them if
        // this migration is rolled back after users have added clinical notes.
    }
};
