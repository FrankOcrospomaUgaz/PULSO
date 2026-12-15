<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('rol')->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(descripcion)) = ?', ['proveedor'])->exists();
        if (!$exists) {
            DB::table('rol')->insert([
                'descripcion' => 'Proveedor',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep the role and its assignments; suppliers may have been created after migration.
    }
};
