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
            $admision = DB::table('modulos')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['admisión'])->first();
            $movimientos = DB::table('tipoopciones')->whereRaw('LOWER(TRIM(descripcion)) = ?', ['movimientos'])->first();
            $referencia = DB::table('menuopciones')->where('accion', 'pacientes')->whereNull('deleted_at')->first();
            if (!$admision || !$movimientos || !$referencia) return;

            $tickets = DB::table('menuopciones')->where('accion', 'tickets')->first();
            $attributes = [
                'descripcion' => 'Tickets de atención',
                'orden' => ((int) DB::table('menuopciones')->where('modulo_id', $admision->id)->whereNull('deleted_at')->where('id', '!=', $tickets->id ?? 0)->max('orden')) + 1,
                'icono' => 'fa-solid fa-ticket',
                'accion' => 'tickets',
                'tabla_id' => $referencia->tabla_id,
                'modulo_id' => $admision->id,
                'tipoopcion_id' => $movimientos->id,
                'acceso_rapido' => 'N',
                'condiciones_ar' => json_encode([]),
                'updated_at' => now(),
                'deleted_at' => null,
            ];
            if (!$tickets) {
                $attributes['created_at'] = now();
                $ticketId = DB::table('menuopciones')->insertGetId($attributes);
            } else {
                $ticketId = $tickets->id;
                DB::table('menuopciones')->where('id', $ticketId)->update($attributes);
            }

            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $ticketId)->get() as $relation) {
                DB::table('rel_seccionopcionmenu')->where('id', $relation->id)->delete();
            }
            foreach (DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $referencia->id)->whereNull('deleted_at')->get() as $relation) {
                $exists = DB::table('rel_seccionopcionmenu')->where('seccion_id', $relation->seccion_id)->where('opcionmenu_id', $ticketId)->whereNull('deleted_at')->exists();
                if (!$exists) DB::table('rel_seccionopcionmenu')->insert(['seccion_id' => $relation->seccion_id, 'opcionmenu_id' => $ticketId, 'created_at' => now(), 'updated_at' => now()]);
            }

            DB::table('permisousuario')->where('menuopcion_id', $ticketId)->delete();
            foreach (DB::table('permisousuario')->where('menuopcion_id', $referencia->id)->where('situacion', true)->whereNull('deleted_at')->get() as $permission) {
                $exists = DB::table('permisousuario')->where('menuopcion_id', $ticketId)->where('perfil_id', $permission->perfil_id)->where('sucursal_id', $permission->sucursal_id)->whereNull('deleted_at')->exists();
                if (!$exists) DB::table('permisousuario')->insert(['situacion' => true, 'menuopcion_id' => $ticketId, 'perfil_id' => $permission->perfil_id, 'sucursal_id' => $permission->sucursal_id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('menuopciones')) return;
        DB::transaction(function () {
            $tickets = DB::table('menuopciones')->where('accion', 'tickets')->first();
            if (!$tickets) return;
            DB::table('rel_seccionopcionmenu')->where('opcionmenu_id', $tickets->id)->delete();
            DB::table('permisousuario')->where('menuopcion_id', $tickets->id)->delete();
            DB::table('menuopciones')->where('id', $tickets->id)->delete();
        });
    }
};
