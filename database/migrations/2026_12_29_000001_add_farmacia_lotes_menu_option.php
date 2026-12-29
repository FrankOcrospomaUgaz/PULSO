<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menuopciones') || !Schema::hasTable('permisousuario')
            || !Schema::hasTable('rel_seccionopcionmenu') || !Schema::hasTable('perfilsucursal')) {
            return;
        }

        DB::transaction(function (): void {
            $stockMenu = DB::table('menuopciones')->where('accion', 'stockproducto')->whereNull('deleted_at')->first();
            if (!$stockMenu) return;

            $now = now();
            $menu = DB::table('menuopciones')->where('accion', 'farmacia.reportes')->first();
            $values = [
                'descripcion' => 'Lotes y vencimientos',
                'orden' => (int) $stockMenu->orden + 1,
                'icono' => 'fa-solid fa-boxes-stacked left',
                'accion' => 'farmacia.reportes',
                'tabla_id' => $stockMenu->tabla_id,
                'modulo_id' => $stockMenu->modulo_id,
                'tipoopcion_id' => $stockMenu->tipoopcion_id,
                'acceso_rapido' => 'N',
                'condiciones_ar' => json_encode([]),
                'updated_at' => $now,
                'deleted_at' => null,
            ];

            if ($menu) {
                $menuId = $menu->id;
                DB::table('menuopciones')->where('id', $menuId)->update($values);
            } else {
                $menuId = DB::table('menuopciones')->insertGetId($values + ['created_at' => $now]);
            }

            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $stockMenu->id)->whereNull('deleted_at')->get() as $relation) {
                $existing = DB::table('rel_seccionopcionmenu')->where('seccion_id', $relation->seccion_id)
                    ->where('opcionmenu_id', $menuId)->first();
                if ($existing) {
                    DB::table('rel_seccionopcionmenu')->where('id', $existing->id)->update(['deleted_at' => null, 'updated_at' => $now]);
                } else {
                    DB::table('rel_seccionopcionmenu')->insert([
                        'seccion_id' => $relation->seccion_id, 'opcionmenu_id' => $menuId,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            // Reuse the exact stock-screen profile access and activate it for every branch.
            $stockPermissions = DB::table('permisousuario')->where('menuopcion_id', $stockMenu->id)
                ->where('situacion', true)->whereNull('deleted_at')->get();
            foreach ($stockPermissions as $permission) {
                $existing = DB::table('permisousuario')->where('menuopcion_id', $menuId)
                    ->where('perfil_id', $permission->perfil_id)->where('sucursal_id', $permission->sucursal_id)->first();
                if ($existing) {
                    DB::table('permisousuario')->where('id', $existing->id)->update([
                        'situacion' => true, 'deleted_at' => null, 'updated_at' => $now,
                    ]);
                } else {
                    DB::table('permisousuario')->insert([
                        'situacion' => true, 'menuopcion_id' => $menuId,
                        'perfil_id' => $permission->perfil_id, 'sucursal_id' => $permission->sucursal_id,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        $menuId = DB::table('menuopciones')->where('accion', 'farmacia.reportes')->value('id');
        if (!$menuId) return;
        DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $menuId)->delete();
        DB::table('permisousuario')->where('menuopcion_id', $menuId)->delete();
        DB::table('menuopciones')->where('id', $menuId)->delete();
    }
};
