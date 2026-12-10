<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menuopciones') || !Schema::hasTable('modulos') || !Schema::hasTable('tipoopciones') || !Schema::hasTable('rel_seccionopcionmenu') || !Schema::hasTable('permisousuario')) return;

        DB::transaction(function () {
            $tickets = DB::table('menuopciones')->where('accion', 'tickets')->first();
            $patients = DB::table('menuopciones')->where('accion', 'pacientes')->whereNull('deleted_at')->first();
            $admission = DB::table('modulos')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['admisión'])->first();
            $movements = DB::table('tipoopciones')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['movimientos'])->first();
            if (!$tickets || !$patients || !$admission || !$movements) return;

            $order = ((int) DB::table('menuopciones')->where('modulo_id', $admission->id)->whereNull('deleted_at')->where('id', '!=', $tickets->id)->max('orden')) + 1;
            DB::table('menuopciones')->where('id', $tickets->id)->update([
                'descripcion' => 'Tickets de atención',
                'orden' => $order,
                'icono' => 'fa-solid fa-ticket',
                'tabla_id' => $patients->tabla_id,
                'modulo_id' => $admission->id,
                'tipoopcion_id' => $movements->id,
                'acceso_rapido' => 'N',
                'condiciones_ar' => json_encode([]),
                'deleted_at' => null,
                'updated_at' => now(),
            ]);

            DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $tickets->id)->delete();
            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $patients->id)->whereNull('deleted_at')->get() as $relation) {
                DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $relation->seccion_id,
                    'opcionmenu_id' => $tickets->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('permisousuario')->where('menuopcion_id', $tickets->id)->delete();
            foreach (DB::table('permisousuario')->where('menuopcion_id', $patients->id)->where('situacion', true)->whereNull('deleted_at')->get() as $permission) {
                DB::table('permisousuario')->insert([
                    'situacion' => true,
                    'menuopcion_id' => $tickets->id,
                    'perfil_id' => $permission->perfil_id,
                    'sucursal_id' => $permission->sucursal_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones') || !Schema::hasTable('rel_seccionopcionmenu') || !Schema::hasTable('permisousuario')) return;

        DB::transaction(function () {
            $tickets = DB::table('menuopciones')->where('accion', 'tickets')->first();
            $citas = DB::table('menuopciones')->where('accion', 'citas')->whereNull('deleted_at')->first();
            if (!$tickets || !$citas) return;

            DB::table('menuopciones')->where('id', $tickets->id)->update([
                'orden' => ((int) $citas->orden) + 1,
                'icono' => 'fa-solid fa-receipt',
                'tabla_id' => $citas->tabla_id,
                'modulo_id' => $citas->modulo_id,
                'tipoopcion_id' => $citas->tipoopcion_id,
                'updated_at' => now(),
            ]);

            DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $tickets->id)->delete();
            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $citas->id)->whereNull('deleted_at')->get() as $relation) {
                DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $relation->seccion_id,
                    'opcionmenu_id' => $tickets->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('permisousuario')->where('menuopcion_id', $tickets->id)->delete();
            foreach (DB::table('permisousuario')->where('menuopcion_id', $citas->id)->where('situacion', true)->whereNull('deleted_at')->get() as $permission) {
                DB::table('permisousuario')->insert([
                    'situacion' => true,
                    'menuopcion_id' => $tickets->id,
                    'perfil_id' => $permission->perfil_id,
                    'sucursal_id' => $permission->sucursal_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
};
