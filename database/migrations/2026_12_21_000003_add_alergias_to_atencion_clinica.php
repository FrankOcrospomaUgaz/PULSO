<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('atencion_clinica', 'alergias')) {
            Schema::table('atencion_clinica', function (Blueprint $table) {
                $table->text('alergias')->nullable()->after('antecedentes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('atencion_clinica', 'alergias')) {
            Schema::table('atencion_clinica', function (Blueprint $table) {
                $table->dropColumn('alergias');
            });
        }
    }
};
