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
        Schema::table('tr_aspirasi', function (Blueprint $table): void {
            $table->enum('jenis_aspirasi', ['osis', 'sekolah'])
                ->default('osis')
                ->after('kode_kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tr_aspirasi', function (Blueprint $table): void {
            $table->dropColumn('jenis_aspirasi');
        });
    }
};
