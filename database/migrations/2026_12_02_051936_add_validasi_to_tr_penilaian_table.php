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
        Schema::table('tr_penilaian', function (Blueprint $table): void {
            $table->enum('status_validasi', ['menunggu', 'disetujui', 'ditolak'])
                ->default('menunggu')
                ->after('id_aspek_penilaian');
            $table->text('catatan_validasi')->nullable()->after('status_validasi');
            $table->foreignId('id_users_validator')
                ->nullable()
                ->after('catatan_validasi')
                ->constrained('users', 'id_users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('validated_at')->nullable()->after('id_users_validator');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tr_penilaian', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('id_users_validator');
            $table->dropColumn(['status_validasi', 'catatan_validasi', 'validated_at']);
        });
    }
};
