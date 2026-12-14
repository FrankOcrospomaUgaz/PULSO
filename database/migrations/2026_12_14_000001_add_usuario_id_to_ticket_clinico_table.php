<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ticket_clinico') || Schema::hasColumn('ticket_clinico', 'usuario_id')) {
            return;
        }

        Schema::table('ticket_clinico', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable()->after('sucursal_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('ticket_clinico') || !Schema::hasColumn('ticket_clinico', 'usuario_id')) {
            return;
        }

        Schema::table('ticket_clinico', function (Blueprint $table) {
            $table->dropConstrainedForeignId('usuario_id');
        });
    }
};
