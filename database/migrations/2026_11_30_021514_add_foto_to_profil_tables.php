<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['users', 'tb_anggota_sekbid', 'tb_profil_kepengurusan'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('foto')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['users', 'tb_anggota_sekbid', 'tb_profil_kepengurusan'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('foto');
            });
        }
    }
};
