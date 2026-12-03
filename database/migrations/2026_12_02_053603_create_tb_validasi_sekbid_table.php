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
        Schema::create('tb_validasi_sekbid', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_sekbid')
                ->constrained('tb_sekbid')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('periode_bulan', 7);
            $table->enum('status_validasi', ['disetujui', 'ditolak']);
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('id_users_validator')
                ->nullable()
                ->constrained('users', 'id_users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['id_sekbid', 'periode_bulan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_validasi_sekbid');
    }
};
