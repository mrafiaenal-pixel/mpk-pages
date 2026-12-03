<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLES_BARU = ['admin', 'guru', 'ketua', 'komc', 'koma', 'komb', 'anggota', 'bendahara', 'umum'];

    private const ROLES_LAMA = ['admin', 'guru', 'ketua', 'komc', 'koma', 'komb', 'anggota', 'bendahara'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->ubahEnum(self::ROLES_BARU, 'umum');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('role', 'umum')->update(['role' => 'anggota']);

        $this->ubahEnum(self::ROLES_LAMA, 'anggota');
    }

    /**
     * MySQL menyimpan daftar peran sebagai tipe ENUM, sementara SQLite tidak.
     *
     * @param  list<string>  $roles
     */
    private function ubahEnum(array $roles, string $default): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $daftarRole = collect($roles)->map(fn (string $role): string => "'{$role}'")->implode(', ');

        DB::statement("ALTER TABLE users MODIFY role ENUM({$daftarRole}) NOT NULL DEFAULT '{$default}'");
    }
};
