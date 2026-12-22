<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ticket_clinico', 'cita_id')) {
            Schema::table('ticket_clinico', function (Blueprint $table) {
                $table->foreignId('cita_id')->nullable()->after('paciente_id')
                    ->constrained('cita_clinica')->nullOnDelete();
            });
        }

        // Associate already attended appointments when their ticket contains
        // the same patient, service, professional, and appointment date.
        DB::table('cita_clinica')->where('estado', 'ATENDIDA')->orderBy('id')->get()->each(function ($appointment) {
            $ticketId = DB::table('ticket_clinico as t')
                ->join('ticket_clinico_detalle as d', 'd.ticket_id', '=', 't.id')
                ->whereNull('t.deleted_at')
                ->whereNull('t.cita_id')
                ->where('t.sucursal_id', $appointment->sucursal_id)
                ->where('t.paciente_id', $appointment->paciente_id)
                ->whereDate('t.fecha_atencion', substr($appointment->inicio, 0, 10))
                ->where('d.servicio_id', $appointment->servicio_id)
                ->where('d.profesional_id', $appointment->profesional_id)
                ->orderByDesc('t.id')
                ->value('t.id');

            if ($ticketId) {
                DB::table('ticket_clinico')->where('id', $ticketId)->update(['cita_id' => $appointment->id]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('ticket_clinico', 'cita_id')) {
            Schema::table('ticket_clinico', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cita_id');
            });
        }
    }
};
