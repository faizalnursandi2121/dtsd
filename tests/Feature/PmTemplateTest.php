<?php

namespace Tests\Feature;

use App\Models\PmReport;
use App\Models\PmTemplate;
use App\Support\PmForms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsData;
use Tests\TestCase;

class PmTemplateTest extends TestCase
{
    use BuildsData, RefreshDatabase;

    private $sa;
    private $admin;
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
        $this->admin = $this->makeUser('admin', $r, [$this->loc, $this->loc2]);
        $this->other = $this->makeUser('admin', $r, [$this->loc2]);
    }

    private function tpl(array $over = []): PmTemplate
    {
        return PmTemplate::create($over + ['name' => 'Tpl '.uniqid(), 'type' => 'harian', 'config' => ['hide' => ['harian' => [3, 5]], 'extra' => ['harian' => ['Cek genset']]], 'is_active' => true]);
    }

    public function test_admin_tidak_bisa_mengelola_template(): void
    {
        $t = $this->tpl();
        $this->actingAs($this->admin)->get(route('pmt.index'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pmt.store'), ['type' => 'harian', 'name' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->delete(route('pmt.destroy', $t))->assertForbidden();
    }

    public function test_super_admin_membuat_mengubah_dan_menghapus_template(): void
    {
        $this->actingAs($this->sa)->post(route('pmt.store'), [
            'type' => 'harian', 'name' => 'Tanpa FO', 'is_active' => 1, 'show' => ['harian' => [1, 2], 'dok_harian' => [1]],
            'extra' => "Cek genset\nCek CCTV", 'location_ids' => [$this->loc],
        ])->assertSessionHasNoErrors();
        $t = PmTemplate::where('name', 'Tanpa FO')->firstOrFail();
        $this->assertTrue($t->is_active);
        $this->assertSame(['Cek genset', 'Cek CCTV'], $t->config['extra']['harian']);
        $this->assertNotContains(1, $t->config['hide']['harian']); // bagian identitas tidak pernah disembunyikan
        $this->assertContains(3, $t->config['hide']['harian']);

        $this->actingAs($this->sa)->put(route('pmt.update', $t), ['name' => 'Tanpa FO v2', 'show' => ['harian' => range(1, 9)], 'location_ids' => []])->assertSessionHasNoErrors();
        $this->assertSame('Tanpa FO v2', $t->fresh()->name);
        $this->assertFalse($t->fresh()->is_active);

        $this->actingAs($this->sa)->delete(route('pmt.destroy', $t))->assertRedirect();
        $this->assertDatabaseMissing('pm_templates', ['id' => $t->id]);
    }

    public function test_template_nonaktif_atau_bukan_untuk_pelanggan_tidak_bisa_dipilih(): void
    {
        $off = $this->tpl(['is_active' => false]);
        $onlyB = $this->tpl();
        $onlyB->locations()->sync([$this->loc2]);
        $std = PmTemplate::where('type', 'harian')->where('name', 'like', 'Standar%')->first();
        $std->update(['is_active' => false]); // sisakan $onlyB (khusus lokasi B) saja

        // lokasi A tidak punya template tersedia -> form standar lengkap
        $this->actingAs($this->admin)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc, 'report_date' => now()->toDateString(), 'pm_template_id' => $off->id])->assertRedirect();
        $r = PmReport::where('location_id', $this->loc)->firstOrFail();
        $this->assertNull($r->pm_template_id);
        $this->assertNull($r->cfg());

        // lokasi B: wajib memilih template yang valid
        $this->actingAs($this->admin)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc2, 'report_date' => now()->toDateString(), 'pm_template_id' => $off->id])->assertRedirect();
        $r2 = PmReport::where('location_id', $this->loc2)->firstOrFail();
        $this->assertSame($onlyB->id, $r2->pm_template_id); // satu-satunya yang tersedia dipilih otomatis
    }

    public function test_laporan_memakai_salinan_template_dan_aman_bila_template_dihapus(): void
    {
        $t = $this->tpl();
        PmTemplate::where('id', '!=', $t->id)->update(['is_active' => false]);
        $this->actingAs($this->admin)->post(route('pmr.store', 'harian'), ['location_id' => $this->loc, 'report_date' => now()->toDateString(), 'pm_template_id' => $t->id])->assertRedirect();
        $r = PmReport::firstOrFail();
        $this->assertSame($t->id, $r->pm_template_id);

        // bagian tersembunyi tidak tersimpan, item tambahan tersimpan
        $this->actingAs($this->admin)->put(route('pmr.update', $r), ['doc' => 'form', 'aksi' => 'simpan', 'f' => ['xt.1.status' => 'NOK', 'cl.1' => 'ok', 'kesimpulan' => 'NORMAL (ALL OK)']])->assertSessionHasNoErrors();
        $d = $r->fresh()->form_data;
        $this->assertSame('NOK', $d['xt.1.status']);
        $this->assertArrayNotHasKey('cl.1', $d);

        $this->actingAs($this->admin)->get(route('pmr.edit', $r))->assertOk()->assertSee('PEMERIKSAAN TAMBAHAN');
        $this->actingAs($this->sa)->delete(route('pmt.destroy', $t))->assertRedirect();
        $this->actingAs($this->sa)->get(route('pmr.print', $r))->assertOk()->assertSee('PEMERIKSAAN TAMBAHAN'); // struktur tetap
    }

    public function test_pratinjau_dan_duplikat(): void
    {
        $t = $this->tpl();
        $this->actingAs($this->sa)->get(route('pmt.preview', $t))->assertOk();
        $this->actingAs($this->sa)->get(route('pmt.preview', [$t, 'doc' => 'dok']))->assertOk();
        $this->actingAs($this->sa)->post(route('pmt.duplicate', $t))->assertRedirect();
        $this->assertSame(1, PmTemplate::where('name', $t->name.' (salinan)')->where('is_active', false)->count());
    }

    public function test_skema_dengan_template(): void
    {
        $cfg = ['hide' => ['harian' => [3]], 'extra' => ['harian' => ['Item X']]];
        $this->assertLessThan(count(PmForms::allowed('harian')), count(PmForms::allowed('harian', $cfg)));
        $this->assertArrayHasKey('xt.1.status', PmForms::allowed('harian', $cfg));
        $this->assertArrayNotHasKey('xt.1.status', PmForms::allowed('harian'));
    }

    public function test_edit_isi_bagian_dan_pratinjau_draf(): void
    {
        $paths = collect(PmForms::editable('harian'))->flatMap(fn ($x) => array_keys($x['items']))->filter(fn ($p) => str_contains($p, '_ck_'))->values();
        $post = ['type' => 'harian', 'name' => 'Kustom', 'is_active' => 1, 'show' => ['harian' => range(1, 9)],
            'st' => ['harian' => [1 => 'IDENTITAS KUSTOM']],
            'it' => ['harian' => [$paths[0] => ['s' => 1, 'l' => 'ITEM NAMA BARU', 'd' => 'KRITERIA BARU'], $paths[1] => ['l' => 'disembunyikan']]]];
        $this->actingAs($this->sa)->post(route('pmt.store'), $post)->assertSessionHasNoErrors();
        $t = PmTemplate::where('name', 'Kustom')->firstOrFail();
        $this->assertSame('IDENTITAS KUSTOM', $t->config['title']['harian'][1]);
        $this->assertSame('ITEM NAMA BARU', $t->config['items']['harian'][$paths[0]]['l']);
        $this->assertSame(1, $t->config['items']['harian'][$paths[1]]['x']);
        $this->actingAs($this->sa)->get(route('pmt.preview', $t))->assertOk()->assertSee('ITEM NAMA BARU')->assertSee('IDENTITAS KUSTOM')->assertSee('pvpane', false);
        $this->actingAs($this->sa)->get(route('pmt.edit', $t))->assertOk()->assertSee('ITEM NAMA BARU');
        $this->actingAs($this->sa)->post(route('pmt.preview.draft'), $post + ['doc' => 'form'])->assertOk()->assertSee('KRITERIA BARU');
        $this->actingAs($this->admin)->post(route('pmt.preview.draft'), $post)->assertForbidden();
    }

    public function test_tambah_bagian_dan_item_baru(): void
    {
        $ed = PmForms::editable('harian');
        $si = collect($ed)->filter(fn ($x) => ! empty($x['addable']))->keys()->first();
        $post = ['type' => 'harian', 'name' => 'Tambahan', 'is_active' => 1, 'show' => ['harian' => range(1, 9)],
            'cs' => ['harian' => ['a' => ['t' => 'Cek genset', 'i' => "Oli\nBBM"]], 'dok_harian' => ['b' => ['t' => 'Foto genset', 'i' => 'Tampak depan']]],
            'ad' => ['harian' => [$si => "Item sendiri | Kriteria sendiri"]]];
        $this->actingAs($this->sa)->post(route('pmt.store'), $post)->assertSessionHasNoErrors();
        $t = PmTemplate::where('name', 'Tambahan')->firstOrFail();
        $this->assertSame(['Oli', 'BBM'], $t->config['custom']['harian'][0]['items']);
        $this->assertNotEmpty($t->config['add']['harian']);
        $this->actingAs($this->sa)->get(route('pmt.preview', $t))->assertOk()->assertSee('Cek genset')->assertSee('Item sendiri');
        $this->actingAs($this->sa)->post(route('pmt.preview.draft', ['embed' => 1]), $post + ['doc' => 'form'])->assertOk()->assertSee('CEK GENSET')->assertSee('data-p', false);
        $this->actingAs($this->sa)->get(route('pmt.edit', $t))->assertOk()->assertSee('Cek genset');
        $this->assertContains('cx1_1', array_keys(PmForms::photoSlots('dok_harian', $t->config)));
    }
}
