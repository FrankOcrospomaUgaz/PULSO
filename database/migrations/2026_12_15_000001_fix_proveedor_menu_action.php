<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menuopciones')) {
            return;
        }

        DB::table('menuopciones')
            ->where('accion', 'proveedor.index')
            ->update(['accion' => 'proveedor', 'updated_at' => now()]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones')) {
            return;
        }

        DB::table('menuopciones')
            ->where('accion', 'proveedor')
            ->where('descripcion', 'Proveedor')
            ->update(['accion' => 'proveedor.index', 'updated_at' => now()]);
    }
};
