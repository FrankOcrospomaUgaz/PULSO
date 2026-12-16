<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_clinico_detalle', function (Blueprint $table) {
            if (!Schema::hasColumn('ticket_clinico_detalle', 'producto_id')) {
                $table->foreignId('producto_id')->nullable()->after('servicio_id')->constrained('producto')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ticket_clinico_detalle', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_clinico_detalle', 'producto_id')) {
                $table->dropConstrainedForeignId('producto_id');
            }
        });
    }
};
