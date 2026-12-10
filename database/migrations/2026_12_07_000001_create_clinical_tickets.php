<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('paciente_clinico') || !Schema::hasTable('servicio_clinico') || !Schema::hasTable('profesional_clinico')) {
            throw new RuntimeException('Las tablas clínicas de pacientes, servicios y profesionales deben existir antes de crear tickets.');
        }

        if (!Schema::hasTable('ticket_clinico')) {
            Schema::create('ticket_clinico', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
                $table->unsignedBigInteger('numero');
                $table->date('fecha');
                $table->date('fecha_atencion');
                $table->foreignId('paciente_id')->constrained('paciente_clinico')->restrictOnDelete();
                $table->string('tipo_paciente', 20)->default('Particular');
                $table->string('condicion', 40)->default('Consulta externa');
                $table->string('plan', 255)->nullable();
                $table->boolean('editar_reparticion')->default(false);
                $table->string('estado', 20)->default('REGISTRADO');
                $table->decimal('total', 12, 2)->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['sucursal_id', 'numero'], 'ticket_clinico_sucursal_numero_unique');
                $table->index(['sucursal_id', 'fecha', 'estado'], 'ticket_clinico_busqueda_idx');
            });
        }

        if (!Schema::hasTable('ticket_clinico_detalle')) {
            Schema::create('ticket_clinico_detalle', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('ticket_clinico')->cascadeOnDelete();
                $table->foreignId('servicio_id')->nullable()->constrained('servicio_clinico')->nullOnDelete();
                $table->foreignId('profesional_id')->nullable()->constrained('profesional_clinico')->nullOnDelete();
                $table->string('descripcion', 255);
                $table->decimal('cantidad', 10, 2)->default(1);
                $table->decimal('precio', 12, 2)->default(0);
                $table->string('descuento_tipo', 20)->default('MONTO');
                $table->decimal('descuento', 12, 2)->default(0);
                $table->decimal('participacion_hospital', 12, 2)->default(0);
                $table->decimal('participacion_profesional', 12, 2)->default(0);
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->timestamps();
                $table->index(['ticket_id', 'id'], 'ticket_detalle_orden_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_clinico_detalle');
        Schema::dropIfExists('ticket_clinico');
    }
};
