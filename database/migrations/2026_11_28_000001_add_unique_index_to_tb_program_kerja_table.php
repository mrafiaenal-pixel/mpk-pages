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
        Schema::table('tb_program_kerja', function (Blueprint $table): void {
            $table->unique('nama_progja', 'tb_program_kerja_nama_progja_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_program_kerja', function (Blueprint $table): void {
            $table->dropUnique('tb_program_kerja_nama_progja_unique');
        });
    }
};
