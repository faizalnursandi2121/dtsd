<?php

namespace Tests\Feature;

use App\Models\PmReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsData;
use Tests\TestCase;

/** Jadwal PM (Super Admin merencanakan, Admin hanya menerima info) + PM Harian/Bulanan. */
class PmWorkflowTest extends TestCase
{
    use BuildsData, RefreshDatabase;

    private $sa;
    private $tech;
    private $other;
    private int $loc;
    private int $loc2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $r = $this->makeRegion();
        $this->loc = $this->makeLocation($r);
        $this->loc2 = $this->makeLocation($r, 'Pelanggan B');
        $this->sa = $this->superAdmin();
        $this->tech = $this->makeUser('admin', $r, [$this->loc]);
        $this->other = $this->makeUser('admin', $r, [$this->loc2]); // tidak punya akses lokasi pertama
    }

    private function report(string $type = 'harian', ?int $loc = null, $user = null)
    {
        $this->actingAs($user ?? $this->tech)->post(route('pmr.store', $type), ['location_id' => $loc ?? $this->loc, 'report_date' => now()->toDateString()])->assertRedirect();

        return PmReport::where('type', $type)->latest('id')->firstOrFail();
    }

    // ---- jadwal
    public function test_super_admin_membuat_jadwal_dengan_teknisi(): void
    {
        $this->actingAs($this->sa)->post(route('pm.store'), ['location_id' => $this->loc, 'technicians' => [$this->tech->id], 'scheduled_date' => now()->addDays(7)->toDateString()])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pm_schedules', ['location_id' => $this->loc, 'status' => 'Terjadwal']);
    }

    public function test_aksi_lama_admin_sudah_dihapus(): void
    {
        foreach (['pm.reschedule', 'pm.pending', 'pm.complete', 'pm.approve', 'pm.reject'] as $n) {
            $this->assertFalse(Route::has($n), "$n seharusnya sudah dihapus");
        }
    }

    public function test_admin_tidak_melihat_jadwal_selesai_dan_tidak_bisa_membuat_jadwal(): void
    {
        $this->makePm($this->loc, [$this->tech->id], 'Terjadwal');
        $done = $this->makePm($this->loc, [$this->tech->id], 'Selesai', ['realized_date' => now()->toDateString()]);
        $res = $this->actingAs($this->tech)->get(route('pm.index'))->assertOk();
        $this->assertCount(1, $res->viewData('rows')->items());
        $this->assertNotContains($done, collect($res->viewData('rows')->items())->pluck('id')->all());
        $this->actingAs($this->tech)->post(route('pm.store'), [])->assertForbidden();
    }

    public function test_halaman_jadwal_pm_super_admin_dan_admin_terbuka(): void
    {
        $this->makePm($this->loc, [$this->tech->id], 'Terjadwal');
        $this->actingAs($this->sa)->get(route('pm.index'))->assertOk()->assertSee('Lokasi berkuota PM');
        $this->actingAs($this->tech)->get(route('pm.index'))->assertOk();
        $this->actingAs($this->sa)->get(route('pm.quota'))->assertOk();
    }

    // ---- PM harian
    public function test_admin_membuat_laporan_harian_dan_tidak_duplikat(): void
    {
        $r = $this->report('harian');
        $this->assertSame('Draft', $r->status);
        $this->actingAs($this->tech)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc, 'report_date' => now()->toDateString()])->assertRedirect(route('pmr.edit', $r));
        $this->assertSame(1, PmReport::where('type', 'harian')->count());
    }

    public function test_super_admin_tidak_bisa_membuat_atau_mengubah(): void
    {
        $this->actingAs($this->sa)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc, 'report_date' => now()->toDateString()])->assertForbidden();
        $r = $this->report('harian');
        $this->actingAs($this->sa)->get(route('pmr.edit', $r))->assertOk();
        $this->actingAs($this->sa)->put(route('pmr.update', $r), ['f' => ['kesimpulan' => 'x']])->assertForbidden();
    }

    public function test_admin_lain_wilayah_tidak_punya_akses(): void
    {
        $r = $this->report('harian');
        $this->actingAs($this->other)->get(route('pmr.edit', $r))->assertForbidden();
        $this->actingAs($this->other)->get(route('pmr.pdf', $r))->assertForbidden();
        $this->actingAs($this->other)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc, 'report_date' => now()->toDateString()])->assertForbidden();
    }

    public function test_simpan_membuang_kunci_tidak_dikenal(): void
    {
        $r = $this->report('harian');
        $this->actingAs($this->tech)->put(route('pmr.update', $r), ['doc' => 'form', 'aksi' => 'simpan', 'f' => ['kesimpulan' => 'Normal', 'hack.key' => 'x']])->assertSessionHasNoErrors();
        $d = $r->fresh()->form_data;
        $this->assertSame('Normal', $d['kesimpulan']);
        $this->assertArrayNotHasKey('hack.key', $d);
    }

    public function test_finalisasi_wajib_kesimpulan_dan_mengunci(): void
    {
        $r = $this->report('harian');
        $this->actingAs($this->tech)->post(route('pmr.finalize', $r), ['lanjut' => 1])->assertSessionHasErrors('final');
        $this->actingAs($this->tech)->put(route('pmr.update', $r), ['doc' => 'form', 'aksi' => 'simpan', 'f' => ['kesimpulan' => 'Normal']]);
        $this->actingAs($this->tech)->post(route('pmr.finalize', $r), ['lanjut' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Final', $r->fresh()->status);
        $this->actingAs($this->tech)->put(route('pmr.update', $r), ['doc' => 'form', 'f' => ['kesimpulan' => 'ubah']])->assertForbidden();
    }

    public function test_super_admin_membuka_kembali_laporan_final(): void
    {
        $r = $this->report('harian');
        $r->update(['status' => 'Final', 'form_data' => ['kesimpulan' => 'ok']]);
        $this->actingAs($this->tech)->post(route('pmr.reopen', $r))->assertForbidden();
        $this->actingAs($this->sa)->post(route('pmr.reopen', $r))->assertSessionHasNoErrors();
        $this->assertSame('Draft', $r->fresh()->status);
    }

    // ---- PM bulanan -> jadwal selesai
    public function test_finalisasi_bulanan_menyelesaikan_jadwal(): void
    {
        $pm = $this->makePm($this->loc, [$this->tech->id], 'Terjadwal', ['planned_date' => now()->toDateString(), 'scheduled_date' => now()->toDateString()]);
        $r = $this->report('bulanan');
        $this->assertSame($pm, (int) $r->pm_schedule_id);
        $this->actingAs($this->tech)->put(route('pmr.update', $r), ['doc' => 'form', 'aksi' => 'final', 'lanjut' => 1, 'f' => ['kesimpulan' => 'Sehat']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pm_schedules', ['id' => $pm, 'status' => 'Selesai']);
        $this->actingAs($this->sa)->post(route('pmr.reopen', $r));
        $this->assertDatabaseHas('pm_schedules', ['id' => $pm, 'status' => 'Terjadwal']);
    }

    // ---- foto
    public function test_unggah_foto_dokumentasi(): void
    {
        $r = $this->report('harian');
        $slot = array_key_first(\App\Support\PmForms::photoSlots('dok_harian'));
        $this->actingAs($this->tech)->post(route('pmr.photo.store', $r), ['slot' => $slot, 'photo' => UploadedFile::fake()->image('a.jpg', 800, 600)])->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('pm_report_photos', ['pm_report_id' => $r->id, 'slot' => $slot]);
        $this->actingAs($this->tech)->get(route('pmr.photo.show', [$r, $slot]))->assertOk();
        $this->actingAs($this->other)->get(route('pmr.photo.show', [$r, $slot]))->assertForbidden();
        $this->actingAs($this->tech)->delete(route('pmr.photo.destroy', $r), ['slot' => $slot])->assertOk();
        $this->assertDatabaseMissing('pm_report_photos', ['pm_report_id' => $r->id, 'slot' => $slot]);
    }

    public function test_unggah_tanda_tangan_pengesahan(): void
    {
        $r = $this->report('harian');
        foreach (['harian', 'dok_harian'] as $form) {
            $this->assertArrayHasKey('ttd_sig_1', \App\Support\PmForms::photoSlots($form));
        }
        $this->actingAs($this->tech)->post(route('pmr.photo.store', $r), ['slot' => 'ttd_sig_1', 'photo' => UploadedFile::fake()->image('ttd.png', 400, 150)])->assertOk();
        $this->assertDatabaseHas('pm_report_photos', ['pm_report_id' => $r->id, 'slot' => 'ttd_sig_1']);
        $this->actingAs($this->tech)->get(route('pmr.print', $r))->assertOk()->assertSee('Tanda tangan', false);
    }

    public function test_foto_slot_asing_dan_file_bukan_gambar_ditolak(): void
    {
        $r = $this->report('harian');
        $slot = array_key_first(\App\Support\PmForms::photoSlots('dok_harian'));
        $this->actingAs($this->tech)->post(route('pmr.photo.store', $r), ['slot' => 'slot_ngawur', 'photo' => UploadedFile::fake()->image('a.jpg')])->assertStatus(422);
        $this->actingAs($this->tech)->postJson(route('pmr.photo.store', $r), ['slot' => $slot, 'photo' => UploadedFile::fake()->create('x.php', 5, 'text/x-php')])->assertStatus(422);
    }

    // ---- cetak / PDF / rekap
    public function test_cetak_dan_rekap(): void
    {
        $r = $this->report('harian');
        $this->actingAs($this->tech)->get(route('pmr.print', $r))->assertOk()->assertSee('FORM PREVENTIVE MAINTENANCE HARIAN');
        $this->actingAs($this->tech)->get(route('pmr.print', [$r, 'doc' => 'dok']))->assertOk();
        $this->actingAs($this->tech)->get(route('pmr.recap', ['location_id' => $this->loc, 'bulan' => now()->format('Y-m')]))->assertOk();
        $this->actingAs($this->tech)->get(route('pmr.recap', ['location_id' => $this->loc, 'format' => 'cetak']))->assertOk();
    }
}
