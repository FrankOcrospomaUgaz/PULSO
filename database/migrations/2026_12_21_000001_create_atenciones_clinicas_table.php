<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('atencion_clinica')) {
            return;
        }

        Schema::create('atencion_clinica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('paciente_clinico')->restrictOnDelete();
            $table->foreignId('profesional_id')->nullable()->constrained('profesional_clinico')->nullOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained('servicio_clinico')->nullOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('cita_clinica')->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->unique()->constrained('ticket_clinico')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendido_at')->useCurrent();
            $table->text('motivo_consulta')->nullable();
            $table->text('antecedentes')->nullable();
            $table->text('evaluacion')->nullable();
            $table->text('diagnostico')->nullable();
            $table->text('tratamiento')->nullable();
            $table->text('indicaciones')->nullable();
            $table->text('evolucion')->nullable();
            $table->string('presion_arterial', 20)->nullable();
            $table->decimal('temperatura', 5, 2)->nullable();
            $table->decimal('peso', 6, 2)->nullable();
            $table->decimal('talla', 5, 2)->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('saturacion_oxigeno')->nullable();
            $table->timestamp('proxima_atencion_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['sucursal_id', 'paciente_id', 'atendido_at'], 'atencion_clinica_historial_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atencion_clinica');
    }
};
