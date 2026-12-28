<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('atencion_clinica')) return;

        DB::table('paciente_clinico')->select('id', 'antecedentes', 'alergias')->orderBy('id')->chunkById(200, function ($patients) {
            foreach ($patients as $patient) {
                $values = [];
                foreach (['antecedentes', 'alergias'] as $field) {
                    if ($patient->{$field} !== null) continue;
                    $value = DB::table('atencion_clinica')->where('paciente_id', $patient->id)
                        ->whereNotNull($field)->orderByDesc('atendido_at')->value($field);
                    if ($value !== null) $values[$field] = $value;
                }
                if ($values) DB::table('paciente_clinico')->where('id', $patient->id)->update($values);
            }
        });
    }

    public function down(): void
    {
        // Keep the copied patient history when rolling back; it is valid patient data.
    }
};
