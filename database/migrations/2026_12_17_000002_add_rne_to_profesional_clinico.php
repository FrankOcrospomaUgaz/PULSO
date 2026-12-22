<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('profesional_clinico')) {
            return;
        }

        Schema::table('profesional_clinico', function (Blueprint $table) {
            if (!Schema::hasColumn('profesional_clinico', 'rne')) {
                $table->string('rne', 60)->nullable();
            }
            $table->string('especialidad', 120)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('profesional_clinico')) {
            return;
        }

        Schema::table('profesional_clinico', function (Blueprint $table) {
            if (Schema::hasColumn('profesional_clinico', 'rne')) {
                $table->dropColumn('rne');
            }
        });
    }
};
