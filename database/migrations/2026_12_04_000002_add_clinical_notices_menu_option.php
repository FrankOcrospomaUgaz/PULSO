<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menuopciones') || !Schema::hasTable('permisousuario') || !Schema::hasTable('rel_seccionopcionmenu')) return;

        DB::transaction(function () {
            $citas = DB::table('menuopciones')->where('accion', 'citas')->whereNull('deleted_at')->first();
            if (!$citas) return;

            $notice = DB::table('menuopciones')->where('accion', 'avisos-clinicos')->first();
            if (!$notice) {
                $noticeId = DB::table('menuopciones')->insertGetId([
                    'descripcion' => 'Avisos clínicos', 'orden' => (int) $citas->orden + 2,
                    'icono' => 'fa-regular fa-bell', 'accion' => 'avisos-clinicos',
                    'tabla_id' => $citas->tabla_id, 'modulo_id' => $citas->modulo_id,
                    'tipoopcion_id' => $citas->tipoopcion_id, 'acceso_rapido' => 'N',
                    'condiciones_ar' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                $noticeId = $notice->id;
                DB::table('menuopciones')->where('id', $noticeId)->update([
                    'descripcion' => 'Avisos clínicos', 'icono' => 'fa-regular fa-bell',
                    'modulo_id' => $citas->modulo_id, 'tipoopcion_id' => $citas->tipoopcion_id,
                    'deleted_at' => null, 'updated_at' => now(),
                ]);
            }

            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $citas->id)->whereNull('deleted_at')->get() as $section) {
                $exists = DB::table('rel_seccionopcionmenu')->where('seccion_id', $section->seccion_id)
                    ->where('opcionmenu_id', $noticeId)->whereNull('deleted_at')->exists();
                if (!$exists) DB::table('rel_seccionopcionmenu')->insert([
                    'seccion_id' => $section->seccion_id, 'opcionmenu_id' => $noticeId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            foreach (DB::table('permisousuario')->where('menuopcion_id', $citas->id)->where('situacion', true)->whereNull('deleted_at')->get() as $permission) {
                $exists = DB::table('permisousuario')->where('menuopcion_id', $noticeId)
                    ->where('perfil_id', $permission->perfil_id)->where('sucursal_id', $permission->sucursal_id)
                    ->whereNull('deleted_at')->exists();
                if (!$exists) DB::table('permisousuario')->insert([
                    'situacion' => true, 'menuopcion_id' => $noticeId,
                    'perfil_id' => $permission->perfil_id, 'sucursal_id' => $permission->sucursal_id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones')) return;
        $notice = DB::table('menuopciones')->where('accion', 'avisos-clinicos')->first();
        if (!$notice) return;
        DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $notice->id)->delete();
        DB::table('permisousuario')->where('menuopcion_id', $notice->id)->delete();
        DB::table('menuopciones')->where('id', $notice->id)->delete();
    }
};
