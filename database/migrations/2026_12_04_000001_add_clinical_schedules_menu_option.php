<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menuopciones') || !Schema::hasTable('permisousuario') || !Schema::hasTable('rel_seccionopcionmenu')) {
            return;
        }

        DB::transaction(function () {
            $citas = DB::table('menuopciones')->where('accion', 'citas')->whereNull('deleted_at')->first();
            if (!$citas) {
                return;
            }

            $horarios = DB::table('menuopciones')->where('accion', 'horarios-clinicos')->first();
            if (!$horarios) {
                $horarioId = DB::table('menuopciones')->insertGetId([
                    'descripcion' => 'Horarios de atención',
                    'orden' => ((int) $citas->orden) + 1,
                    'icono' => 'fa-regular fa-clock',
                    'accion' => 'horarios-clinicos',
                    'tabla_id' => $citas->tabla_id,
                    'modulo_id' => $citas->modulo_id,
                    'tipoopcion_id' => $citas->tipoopcion_id,
                    'acceso_rapido' => 'N',
                    'condiciones_ar' => json_encode([]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $horarioId = $horarios->id;
                DB::table('menuopciones')->where('id', $horarioId)->update([
                    'descripcion' => 'Horarios de atención',
                    'icono' => 'fa-regular fa-clock',
                    'modulo_id' => $citas->modulo_id,
                    'tipoopcion_id' => $citas->tipoopcion_id,
                    'updated_at' => now(),
                    'deleted_at' => null,
                ]);
            }

            $secciones = DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $citas->id)->whereNull('deleted_at')->get();
            foreach ($secciones as $relacion) {
                $exists = DB::table('rel_seccionopcionmenu')
                    ->where('seccion_id', $relacion->seccion_id)
                    ->where('opcionmenu_id', $horarioId)
                    ->whereNull('deleted_at')->exists();
                if (!$exists) {
                    DB::table('rel_seccionopcionmenu')->insert([
                        'seccion_id' => $relacion->seccion_id,
                        'opcionmenu_id' => $horarioId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $permisos = DB::table('permisousuario')
                ->where('menuopcion_id', $citas->id)
                ->where('situacion', true)
                ->whereNull('deleted_at')->get();
            foreach ($permisos as $permiso) {
                $exists = DB::table('permisousuario')
                    ->where('menuopcion_id', $horarioId)
                    ->where('perfil_id', $permiso->perfil_id)
                    ->where('sucursal_id', $permiso->sucursal_id)
                    ->whereNull('deleted_at')->exists();
                if (!$exists) {
                    DB::table('permisousuario')->insert([
                        'situacion' => true,
                        'menuopcion_id' => $horarioId,
                        'perfil_id' => $permiso->perfil_id,
                        'sucursal_id' => $permiso->sucursal_id,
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

        DB::transaction(function () {
            $horarios = DB::table('menuopciones')->where('accion', 'horarios-clinicos')->first();
            if (!$horarios) {
                return;
            }
            DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $horarios->id)->delete();
            DB::table('permisousuario')->where('menuopcion_id', $horarios->id)->delete();
            DB::table('menuopciones')->where('id', $horarios->id)->delete();
        });
    }
};
