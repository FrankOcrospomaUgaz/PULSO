<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('lote_producto')) {
            Schema::create('lote_producto', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('producto')->cascadeOnDelete();
                $table->foreignId('sucursal_id')->constrained('sucursal')->cascadeOnDelete();
                $table->foreignId('det_movcompra_id')->nullable()->constrained('det_movcompra')->nullOnDelete();
                $table->foreignId('unidadbase_id')->constrained('unidad');
                $table->string('codigo_lote', 100);
                $table->date('fecha_vencimiento');
                $table->date('fecha_ingreso');
                $table->decimal('cantidad_inicial', 24, 6);
                $table->decimal('cantidad_disponible', 24, 6);
                $table->string('situacion', 1)->default('A');
                $table->timestamps();
                $table->softDeletes();
                $table->index(['sucursal_id', 'producto_id', 'fecha_vencimiento']);
            });
        }

        if (Schema::hasTable('kardex') && !Schema::hasColumn('kardex', 'lote_producto_id')) {
            Schema::table('kardex', function (Blueprint $table) {
                $table->foreignId('lote_producto_id')->nullable()->after('producto_id')->constrained('lote_producto')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kardex') && Schema::hasColumn('kardex', 'lote_producto_id')) {
            Schema::table('kardex', fn (Blueprint $table) => $table->dropConstrainedForeignId('lote_producto_id'));
        }
        Schema::dropIfExists('lote_producto');
    }
};
