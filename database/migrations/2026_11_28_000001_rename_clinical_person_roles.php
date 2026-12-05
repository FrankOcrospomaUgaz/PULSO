<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rol')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['cliente'])
            ->update(['descripcion' => 'Paciente', 'updated_at' => now()]);
        DB::table('rol')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['proveedor'])
            ->update(['descripcion' => 'Profesional', 'updated_at' => now()]);

        foreach (['Paciente', 'Profesional'] as $descripcion) {
            $exists = DB::table('rol')->whereRaw('LOWER(TRIM(descripcion)) = ?', [mb_strtolower($descripcion)])->exists();
            if (!$exists) {
                DB::table('rol')->insert([
                    'descripcion' => $descripcion,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('rol')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['paciente'])
            ->update(['descripcion' => 'Cliente', 'updated_at' => now()]);
        DB::table('rol')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['profesional'])
            ->update(['descripcion' => 'Proveedor', 'updated_at' => now()]);
    }
};
