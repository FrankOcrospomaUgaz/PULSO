<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paciente_clinico', function (Blueprint $table) {
            if (!Schema::hasColumn('paciente_clinico', 'codigo_historia')) $table->string('codigo_historia', 20)->nullable()->unique();
            if (!Schema::hasColumn('paciente_clinico', 'ocupacion')) $table->string('ocupacion', 150)->nullable();
            if (!Schema::hasColumn('paciente_clinico', 'telefono_secundario')) $table->string('telefono_secundario', 40)->nullable();
            if (!Schema::hasColumn('paciente_clinico', 'estado_civil')) $table->string('estado_civil', 40)->nullable();
            if (!Schema::hasColumn('paciente_clinico', 'familiar_responsable')) $table->string('familiar_responsable', 180)->nullable();
            if (!Schema::hasColumn('paciente_clinico', 'derivado_por')) $table->string('derivado_por', 180)->nullable();
        });

        DB::table('paciente_clinico')->select('id', 'codigo_historia')->orderBy('id')->chunkById(200, function ($patients) {
            foreach ($patients as $patient) {
                if (!$patient->codigo_historia) {
                    DB::table('paciente_clinico')->where('id', $patient->id)->update([
                        'codigo_historia' => 'P'.str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('paciente_clinico', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['codigo_historia', 'ocupacion', 'telefono_secundario', 'estado_civil', 'familiar_responsable', 'derivado_por'],
                fn ($column) => Schema::hasColumn('paciente_clinico', $column)
            ));
            if (in_array('codigo_historia', $columns, true)) $table->dropUnique('paciente_clinico_codigo_historia_unique');
            if ($columns) $table->dropColumn($columns);
        });
    }
};
