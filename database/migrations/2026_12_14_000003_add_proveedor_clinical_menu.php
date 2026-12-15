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

        DB::transaction(function (): void {
            $section = DB::table('secciones')
                ->where('descripcion', 'Pulso+ · Gestión clínica')
                ->whereNull('deleted_at')
                ->first();
            $products = DB::table('menuopciones')->where('accion', 'producto')->whereNull('deleted_at')->first();
            if (!$section || !$products) {
                return;
            }

            $menu = DB::table('menuopciones')->whereIn('accion', ['proveedor', 'proveedor.index'])->first();
            $menuData = [
                'descripcion' => 'Proveedor',
                'orden' => max(1, (int) $products->orden + 1),
                'icono' => 'fa-solid fa-truck-medical',
                'accion' => 'proveedor',
                'tabla_id' => 32,
                'modulo_id' => $products->modulo_id,
                'tipoopcion_id' => 2,
                'acceso_rapido' => 'N',
                'condiciones_ar' => json_encode([]),
                'updated_at' => now(),
                'deleted_at' => null,
            ];

            if ($menu) {
                $menuId = $menu->id;
                DB::table('menuopciones')->where('id', $menuId)->update($menuData);
            } else {
                $menuData['created_at'] = now();
                $menuId = DB::table('menuopciones')->insertGetId($menuData);
            }

            $relation = DB::table('rel_seccionopcionmenu')
                ->where('seccion_id', $section->id)
                ->where('opcionmenu_id', $menuId)
                ->first();
            if ($relation) {
                DB::table('rel_seccionopcionmenu')->where('id', $relation->id)->update([
                    'deleted_at' => null,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $section->id,
                    'opcionmenu_id' => $menuId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (!Schema::hasTable('permisousuario')) {
                return;
            }

            foreach (DB::table('permisousuario')->where('menuopcion_id', $products->id)->where('situacion', true)->whereNull('deleted_at')->get() as $permission) {
                $existingPermission = DB::table('permisousuario')
                    ->where('menuopcion_id', $menuId)
                    ->where('perfil_id', $permission->perfil_id)
                    ->where('sucursal_id', $permission->sucursal_id)
                    ->first();
                if ($existingPermission) {
                    DB::table('permisousuario')->where('id', $existingPermission->id)->update([
                        'situacion' => true,
                        'deleted_at' => null,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('permisousuario')->insert([
                        'situacion' => true,
                        'menuopcion_id' => $menuId,
                        'perfil_id' => $permission->perfil_id,
                        'sucursal_id' => $permission->sucursal_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones')) {
            return;
        }

        $menuId = DB::table('menuopciones')->whereIn('accion', ['proveedor', 'proveedor.index'])->value('id');
        if (!$menuId) {
            return;
        }

        DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $menuId)->delete();
        if (Schema::hasTable('permisousuario')) {
            DB::table('permisousuario')->where('menuopcion_id', $menuId)->delete();
        }
        DB::table('menuopciones')->where('id', $menuId)->delete();
    }
};
