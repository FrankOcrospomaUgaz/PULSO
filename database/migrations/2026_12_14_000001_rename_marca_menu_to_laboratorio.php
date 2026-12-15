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
            ->whereIn('accion', ['marca', 'marca.index'])
            ->whereNull('deleted_at')
            ->update(['descripcion' => 'Laboratorio', 'updated_at' => now()]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones')) {
            return;
        }

        DB::table('menuopciones')
            ->whereIn('accion', ['marca', 'marca.index'])
            ->where('descripcion', 'Laboratorio')
            ->update(['descripcion' => 'Marca', 'updated_at' => now()]);
    }
};
