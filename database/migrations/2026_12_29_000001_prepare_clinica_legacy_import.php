<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('especialidad_clinica')) {
            Schema::create('especialidad_clinica', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
                $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                $table->string('nombre', 180);
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['sucursal_id', 'legacy_clinica_id'], 'especialidad_clinica_legacy_unique');
                $table->index(['sucursal_id', 'nombre']);
            });
        }

        if (!Schema::hasTable('cie_clinico')) {
            Schema::create('cie_clinico', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
                $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                $table->string('codigo', 40)->nullable();
                $table->text('descripcion');
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['sucursal_id', 'legacy_clinica_id'], 'cie_clinico_legacy_unique');
                $table->index(['sucursal_id', 'codigo']);
            });
        }

        if (!Schema::hasTable('clinica_import_record')) {
            Schema::create('clinica_import_record', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
                $table->string('source_table', 100);
                $table->string('source_key', 120);
                $table->string('target_table', 100)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->jsonb('payload');
                $table->timestamps();
                $table->unique(['sucursal_id', 'source_table', 'source_key'], 'clinica_import_record_source_unique');
                $table->index(['sucursal_id', 'target_table', 'target_id'], 'clinica_import_record_target_idx');
            });
        }

        if (Schema::hasTable('persona')) {
            Schema::table('persona', function (Blueprint $table) {
                if (!Schema::hasColumn('persona', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('persona', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('persona', 'persona_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'persona_sucursal_legacy_clinica_unique');
                }
            });
        }

        if (Schema::hasTable('paciente_clinico')) {
            Schema::table('paciente_clinico', function (Blueprint $table) {
                if (!Schema::hasColumn('paciente_clinico', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('paciente_clinico', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('paciente_clinico', 'paciente_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'paciente_sucursal_legacy_clinica_unique');
                }
            });
        }

        if (Schema::hasTable('profesional_clinico')) {
            Schema::table('profesional_clinico', function (Blueprint $table) {
                if (!Schema::hasColumn('profesional_clinico', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('profesional_clinico', 'especialidad_id')) $table->foreignId('especialidad_id')->nullable()->constrained('especialidad_clinica')->nullOnDelete();
                if (!Schema::hasColumn('profesional_clinico', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('profesional_clinico', 'profesional_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'profesional_sucursal_legacy_clinica_unique');
                }
            });
        }

        if (Schema::hasTable('servicio_clinico')) {
            Schema::table('servicio_clinico', function (Blueprint $table) {
                if (!Schema::hasColumn('servicio_clinico', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'tipo_servicio_legado')) $table->string('tipo_servicio_legado', 180)->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'plan_legado_id')) $table->unsignedBigInteger('plan_legado_id')->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'tarifario_legado_id')) $table->unsignedBigInteger('tarifario_legado_id')->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'tipo_pago_legado')) $table->string('tipo_pago_legado', 100)->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'modo_legado')) $table->string('modo_legado', 100)->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'factor_legado')) $table->decimal('factor_legado', 14, 6)->nullable();
                if (!Schema::hasColumn('servicio_clinico', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('servicio_clinico', 'servicio_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'servicio_sucursal_legacy_clinica_unique');
                }
            });
        }

        if (Schema::hasTable('producto')) {
            Schema::table('producto', function (Blueprint $table) {
                if (!Schema::hasColumn('producto', 'codigo_barras')) $table->string('codigo_barras', 100)->nullable();
                if (!Schema::hasColumn('producto', 'registro_sanitario')) $table->string('registro_sanitario', 100)->nullable();
                if (!Schema::hasColumn('producto', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable()->unique('producto_legacy_clinica_unique');
                if (!Schema::hasColumn('producto', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
            });
        }

        if (Schema::hasTable('atencion_clinica')) {
            Schema::table('atencion_clinica', function (Blueprint $table) {
                if (!Schema::hasColumn('atencion_clinica', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('atencion_clinica', 'numero_historia')) $table->string('numero_historia', 40)->nullable();
                if (!Schema::hasColumn('atencion_clinica', 'sintomas')) $table->text('sintomas')->nullable();
                if (!Schema::hasColumn('atencion_clinica', 'cie_clinico_id')) $table->foreignId('cie_clinico_id')->nullable()->constrained('cie_clinico')->nullOnDelete();
                if (!Schema::hasColumn('atencion_clinica', 'legacy_doctor_id')) $table->unsignedBigInteger('legacy_doctor_id')->nullable();
                if (!Schema::hasColumn('atencion_clinica', 'legacy_ticket_id')) $table->unsignedBigInteger('legacy_ticket_id')->nullable();
                if (!Schema::hasColumn('atencion_clinica', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('atencion_clinica', 'atencion_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'atencion_sucursal_legacy_clinica_unique');
                }
            });
        }

        if (Schema::hasTable('lote_producto')) {
            Schema::table('lote_producto', function (Blueprint $table) {
                if (!Schema::hasColumn('lote_producto', 'legacy_clinica_id')) $table->unsignedBigInteger('legacy_clinica_id')->nullable();
                if (!Schema::hasColumn('lote_producto', 'datos_legado')) $table->jsonb('datos_legado')->nullable();
                if (!Schema::hasIndex('lote_producto', 'lote_sucursal_legacy_clinica_unique')) {
                    $table->unique(['sucursal_id', 'legacy_clinica_id'], 'lote_sucursal_legacy_clinica_unique');
                }
                $table->date('fecha_ingreso')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('atencion_clinica')) {
            Schema::table('atencion_clinica', function (Blueprint $table) {
                if (Schema::hasColumn('atencion_clinica', 'cie_clinico_id')) $table->dropConstrainedForeignId('cie_clinico_id');
                if (Schema::hasIndex('atencion_clinica', 'atencion_sucursal_legacy_clinica_unique')) $table->dropUnique('atencion_sucursal_legacy_clinica_unique');
                foreach (['legacy_clinica_id', 'numero_historia', 'sintomas', 'legacy_doctor_id', 'legacy_ticket_id', 'datos_legado'] as $column) {
                    if (Schema::hasColumn('atencion_clinica', $column)) $table->dropColumn($column);
                }
            });
        }

        if (Schema::hasTable('lote_producto')) {
            Schema::table('lote_producto', function (Blueprint $table) {
                if (Schema::hasIndex('lote_producto', 'lote_sucursal_legacy_clinica_unique')) $table->dropUnique('lote_sucursal_legacy_clinica_unique');
                foreach (['legacy_clinica_id', 'datos_legado'] as $column) {
                    if (Schema::hasColumn('lote_producto', $column)) $table->dropColumn($column);
                }
            });
        }

        foreach (['servicio_clinico', 'profesional_clinico', 'paciente_clinico', 'persona'] as $tableName) {
            if (!Schema::hasTable($tableName)) continue;
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasIndex($tableName, $tableName === 'servicio_clinico' ? 'servicio_sucursal_legacy_clinica_unique' : ($tableName === 'profesional_clinico' ? 'profesional_sucursal_legacy_clinica_unique' : ($tableName === 'paciente_clinico' ? 'paciente_sucursal_legacy_clinica_unique' : 'persona_sucursal_legacy_clinica_unique')))) {
                    $index = $tableName === 'servicio_clinico' ? 'servicio_sucursal_legacy_clinica_unique' : ($tableName === 'profesional_clinico' ? 'profesional_sucursal_legacy_clinica_unique' : ($tableName === 'paciente_clinico' ? 'paciente_sucursal_legacy_clinica_unique' : 'persona_sucursal_legacy_clinica_unique'));
                    $table->dropUnique($index);
                }
                if ($tableName === 'profesional_clinico' && Schema::hasColumn($tableName, 'especialidad_id')) $table->dropConstrainedForeignId('especialidad_id');
                $columns = $tableName === 'servicio_clinico'
                    ? ['legacy_clinica_id', 'tipo_servicio_legado', 'plan_legado_id', 'tarifario_legado_id', 'tipo_pago_legado', 'modo_legado', 'factor_legado', 'datos_legado']
                    : ($tableName === 'profesional_clinico' ? ['legacy_clinica_id', 'datos_legado'] : ($tableName === 'paciente_clinico' ? ['legacy_clinica_id', 'datos_legado'] : ['legacy_clinica_id', 'datos_legado']));
                foreach ($columns as $column) if (Schema::hasColumn($tableName, $column)) $table->dropColumn($column);
            });
        }

        if (Schema::hasTable('producto')) {
            Schema::table('producto', function (Blueprint $table) {
                if (Schema::hasColumn('producto', 'legacy_clinica_id')) $table->dropUnique('producto_legacy_clinica_unique');
                foreach (['codigo_barras', 'registro_sanitario', 'legacy_clinica_id', 'datos_legado'] as $column) {
                    if (Schema::hasColumn('producto', $column)) $table->dropColumn($column);
                }
            });
        }

        Schema::dropIfExists('clinica_import_record');
        Schema::dropIfExists('cie_clinico');
        Schema::dropIfExists('especialidad_clinica');
    }
};
