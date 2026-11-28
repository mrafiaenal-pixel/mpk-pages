<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BendaharaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_mengembalikan_json_saat_diminta_untuk_role_yang_diizinkan(): void
    {
        $bendahara = User::factory()->withRole('bendahara')->create();

        Bendahara::create([
            'id_users' => $bendahara->id_users,
            'keterangan' => 'Kas masuk filtered',
            'nominal' => 100000,
            'tipe' => 'masuk',
            'tanggal' => '2026-11-20',
        ]);
        Bendahara::create([
            'id_users' => $bendahara->id_users,
            'keterangan' => 'Kas keluar filtered',
            'nominal' => 25000,
            'tipe' => 'keluar',
            'tanggal' => '2026-11-21',
        ]);

        $this->actingAs($bendahara)
            ->getJson(route('admin.bendahara.index', ['tipe' => 'masuk']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.keterangan', 'Kas masuk filtered')
            ->assertJsonMissing(['keterangan' => 'Kas keluar filtered']);

        $this->actingAs($bendahara)
            ->get(route('admin.bendahara.index'))
            ->assertOk()
            ->assertSee('Riwayat Transaksi Uang Kas');
    }

    public function test_summary_menghitung_total_masuk_keluar_dan_sisa_dengan_benar(): void
    {
        $bendahara = User::factory()->withRole('bendahara')->create();

        foreach ([
            ['Masuk satu', 100000, 'masuk', '2026-11-20'],
            ['Masuk dua', 50000, 'masuk', '2026-11-21'],
            ['Keluar satu', 30000, 'keluar', '2026-11-22'],
            ['Di luar rentang', 999999, 'masuk', '2026-12-01'],
        ] as [$keterangan, $nominal, $tipe, $tanggal]) {
            Bendahara::create([
                'id_users' => $bendahara->id_users,
                'keterangan' => $keterangan,
                'nominal' => $nominal,
                'tipe' => $tipe,
                'tanggal' => $tanggal,
            ]);
        }

        $this->actingAs($bendahara)
            ->getJson(route('admin.bendahara.summary', [
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertExactJson([
                'masuk' => 150000,
                'keluar' => 30000,
                'sisa' => 120000,
            ]);
    }

    public function test_export_csv_mengikuti_filter_dan_format_tanggal_tidak_error(): void
    {
        $ketua = User::factory()->withRole('ketua')->create();

        Bendahara::create([
            'id_users' => $ketua->id_users,
            'keterangan' => 'Export masuk',
            'nominal' => 100000,
            'tipe' => 'masuk',
            'tanggal' => '2026-11-20',
        ]);
        Bendahara::create([
            'id_users' => $ketua->id_users,
            'keterangan' => 'Export keluar',
            'nominal' => 10000,
            'tipe' => 'keluar',
            'tanggal' => '2026-11-21',
        ]);
        Bendahara::create([
            'id_users' => $ketua->id_users,
            'keterangan' => 'Export di luar rentang',
            'nominal' => 777000,
            'tipe' => 'masuk',
            'tanggal' => '2026-12-01',
        ]);

        $response = $this->actingAs($ketua)->get(route('admin.bendahara.export', [
            'tipe' => 'masuk',
            'dari' => '2026-11-01',
            'sampai' => '2026-11-30',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('Export masuk', $content);
        $this->assertStringContainsString('2026-11-20', $content);
        $this->assertStringNotContainsString('Export keluar', $content);
        $this->assertStringNotContainsString('Export di luar rentang', $content);
    }

    public function test_role_selain_bendahara_ketua_dan_admin_ditolak(): void
    {
        foreach (['koma', 'komb', 'guru', 'anggota'] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get(route('admin.bendahara.index'))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)
                ->getJson(route('admin.bendahara.summary'))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)
                ->get(route('admin.bendahara.export'))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)
                ->post(route('admin.bendahara.store'), [
                    'keterangan' => 'Transaksi ilegal',
                    'nominal' => 1000,
                    'tipe' => 'masuk',
                    'tanggal' => now()->toDateString(),
                ])
                ->assertRedirect(route('admin.dashboard'));
        }

        $this->assertDatabaseMissing('tb_uang_kas', ['keterangan' => 'Transaksi ilegal']);
    }

    public function test_nominal_desimal_dapat_dicatat(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('admin.bendahara.store'), [
                'keterangan' => 'Kas desimal',
                'nominal' => 12500.50,
                'tipe' => 'keluar',
                'tanggal' => '2026-11-28',
            ])
            ->assertRedirect(route('admin.bendahara.index'))
            ->assertSessionHas('success');

        $this->assertSame(12500.5, (float) Bendahara::firstOrFail()->nominal);
    }
}
