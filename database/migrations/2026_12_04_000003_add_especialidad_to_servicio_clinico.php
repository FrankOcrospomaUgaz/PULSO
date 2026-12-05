<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('servicio_clinico')) {
            return;
        }

        if (!Schema::hasColumn('servicio_clinico', 'especialidad')) {
            Schema::table('servicio_clinico', function (Blueprint $table) {
                $table->string('especialidad', 150)->nullable()->after('nombre');
            });
        }

        DB::table('servicio_clinico')
            ->where(function ($query) {
                $query->whereNull('especialidad')->orWhere('especialidad', '');
            })
            ->orderBy('id')
            ->get(['id', 'nombre', 'descripcion'])
            ->each(function ($service) {
                $text = Str::lower(Str::ascii($service->nombre.' '.($service->descripcion ?? '')));
                $specialty = match (true) {
                    str_contains($text, 'pediatr') || str_contains($text, 'crecimiento') => 'Pediatría',
                    str_contains($text, 'nutric') || str_contains($text, 'alimentacion') => 'Nutrición',
                    str_contains($text, 'odontolog') || str_contains($text, 'dental') => 'Odontología',
                    str_contains($text, 'psicolog') => 'Psicología',
                    str_contains($text, 'dermatolog') => 'Dermatología',
                    str_contains($text, 'ginecolog') || str_contains($text, 'obstetr') => 'Ginecología',
                    str_contains($text, 'cardiolog') => 'Cardiología',
                    default => 'Medicina general',
                };

                DB::table('servicio_clinico')->where('id', $service->id)->update(['especialidad' => $specialty]);
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('servicio_clinico') && Schema::hasColumn('servicio_clinico', 'especialidad')) {
            Schema::table('servicio_clinico', function (Blueprint $table) {
                $table->dropColumn('especialidad');
            });
        }
    }
};
