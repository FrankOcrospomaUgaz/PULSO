<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('secciones') || !Schema::hasTable('menuopciones') || !Schema::hasTable('rel_seccionopcionmenu')) {
            return;
        }

        DB::transaction(function () {
            $reportsSection = DB::table('secciones')->where('descripcion', 'Reportes clínicos')->whereNull('deleted_at')->first();
            $clinicalSection = DB::table('secciones')->where('descripcion', 'Pulso+ · Gestión clínica')->whereNull('deleted_at')->first();
            $reportsMenu = DB::table('menuopciones')->where('accion', 'report.citas')->whereNull('deleted_at')->first();

            if (!$reportsSection || !$clinicalSection || !$reportsMenu) {
                return;
            }

            $targetRelation = DB::table('rel_seccionopcionmenu')
                ->where('seccion_id', $clinicalSection->id)
                ->where('opcionmenu_id', $reportsMenu->id)
                ->first();

            if ($targetRelation) {
                DB::table('rel_seccionopcionmenu')->where('id', $targetRelation->id)->update([
                    'deleted_at' => null,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $clinicalSection->id,
                    'opcionmenu_id' => $reportsMenu->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('rel_seccionopcionmenu')
                ->where('seccion_id', $reportsSection->id)
                ->where('opcionmenu_id', $reportsMenu->id)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now(), 'updated_at' => now()]);

            DB::table('secciones')->where('id', $reportsSection->id)->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('secciones') || !Schema::hasTable('menuopciones') || !Schema::hasTable('rel_seccionopcionmenu')) {
            return;
        }

        DB::transaction(function () {
            $reportsSection = DB::table('secciones')->where('descripcion', 'Reportes clínicos')->first();
            $clinicalSection = DB::table('secciones')->where('descripcion', 'Pulso+ · Gestión clínica')->whereNull('deleted_at')->first();
            $reportsMenu = DB::table('menuopciones')->where('accion', 'report.citas')->whereNull('deleted_at')->first();

            if (!$reportsSection || !$clinicalSection || !$reportsMenu) {
                return;
            }

            DB::table('secciones')->where('id', $reportsSection->id)->update(['deleted_at' => null, 'updated_at' => now()]);

            $sourceRelation = DB::table('rel_seccionopcionmenu')
                ->where('seccion_id', $reportsSection->id)
                ->where('opcionmenu_id', $reportsMenu->id)
                ->first();

            if ($sourceRelation) {
                DB::table('rel_seccionopcionmenu')->where('id', $sourceRelation->id)->update(['deleted_at' => null, 'updated_at' => now()]);
            } else {
                DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $reportsSection->id,
                    'opcionmenu_id' => $reportsMenu->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('rel_seccionopcionmenu')
                ->where('seccion_id', $clinicalSection->id)
                ->where('opcionmenu_id', $reportsMenu->id)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now(), 'updated_at' => now()]);
        });
    }
};
