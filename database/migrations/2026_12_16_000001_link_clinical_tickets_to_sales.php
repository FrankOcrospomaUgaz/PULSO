<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_clinico', function (Blueprint $table) {
            if (!Schema::hasColumn('ticket_clinico', 'movventa_id')) {
                $table->foreignId('movventa_id')->nullable()->after('usuario_id')
                    ->constrained('movventa')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ticket_clinico', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_clinico', 'movventa_id')) {
                $table->dropConstrainedForeignId('movventa_id');
            }
        });
    }
};
