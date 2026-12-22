<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('servicio_clinico')) {
            return;
        }

        Schema::table('servicio_clinico', function (Blueprint $table) {
            if (!Schema::hasColumn('servicio_clinico', 'participacion_hospital')) {
                $table->decimal('participacion_hospital', 12, 2)->default(0);
            }
            if (!Schema::hasColumn('servicio_clinico', 'participacion_profesional')) {
                $table->decimal('participacion_profesional', 12, 2)->default(0);
            }
        });

        DB::table('servicio_clinico')->orderBy('id')->get(['id', 'precio'])->each(function ($service) {
            $hospital = round((float) $service->precio * 0.70, 2);
            DB::table('servicio_clinico')->where('id', $service->id)->update([
                'participacion_hospital' => $hospital,
                'participacion_profesional' => round((float) $service->precio - $hospital, 2),
            ]);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('servicio_clinico')) {
            Schema::table('servicio_clinico', function (Blueprint $table) {
                if (Schema::hasColumn('servicio_clinico', 'participacion_profesional')) {
                    $table->dropColumn('participacion_profesional');
                }
                if (Schema::hasColumn('servicio_clinico', 'participacion_hospital')) {
                    $table->dropColumn('participacion_hospital');
                }
            });
        }
    }
};
