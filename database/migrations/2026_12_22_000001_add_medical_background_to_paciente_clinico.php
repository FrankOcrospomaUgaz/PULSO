<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paciente_clinico', function (Blueprint $table) {
            if (!Schema::hasColumn('paciente_clinico', 'antecedentes')) {
                $table->text('antecedentes')->nullable();
            }
            if (!Schema::hasColumn('paciente_clinico', 'alergias')) {
                $table->text('alergias')->nullable();
            }
        });

    }

    public function down(): void
    {
        Schema::table('paciente_clinico', function (Blueprint $table) {
            $columns = array_values(array_filter(['antecedentes', 'alergias'], fn ($column) => Schema::hasColumn('paciente_clinico', $column)));
            if ($columns) $table->dropColumn($columns);
        });
    }
};
