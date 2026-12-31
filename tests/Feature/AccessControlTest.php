<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use BuildsData, RefreshDatabase;

    private $admin;
    private int $locA;
    private int $locB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCategories();
        $r1 = $this->makeRegion('Jakarta');
        $r2 = $this->makeRegion('Bandung');
        $this->locA = $this->makeLocation($r1, 'Pelanggan A');
        $this->locB = $this->makeLocation($r2, 'Pelanggan B');
        $this->admin = $this->makeUser('admin', $r1, [$this->locA]);
    }

    public function test_admin_ditolak_di_menu_khusus_super_admin(): void
    {
        foreach (['users.index', 'master.pelanggan.index', 'pm.create'] as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertForbidden();
        }
    }

    public function test_super_admin_boleh_di_menu_khusus_super_admin(): void
    {
        $sa = $this->superAdmin();
        foreach (['users.index', 'master.pelanggan.index', 'pm.create'] as $name) {
            $this->actingAs($sa)->get(route($name))->assertOk();
        }
    }

    public function test_admin_tidak_bisa_membuat_user(): void
    {
        $this->actingAs($this->admin)->post(route('users.store'), ['name' => 'X', 'email' => 'x@test.local', 'role' => 'super_admin'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@test.local']);
    }

    public function test_admin_tidak_bisa_mengubah_asset_wilayah_lain(): void
    {
        $other = $this->makeUser('admin', \DB::table('locations')->where('id', $this->locB)->value('region_id'), [$this->locB]);
        $asset = $this->makeAsset($this->locB, $other->id);
        $this->actingAs($this->admin)->get(route('assets.edit', $asset))->assertStatus(403);
        $this->actingAs($this->admin)->put(route('assets.update', $asset), ['brand' => 'Diretas'])->assertStatus(403);
        $this->assertDatabaseMissing('assets', ['id' => $asset, 'brand' => 'Diretas']);
    }

    public function test_admin_tidak_bisa_menghapus_asset_walau_miliknya(): void
    {
        $asset = $this->makeAsset($this->locA, $this->admin->id);
        $this->actingAs($this->admin)->delete(route('assets.destroy', $asset))->assertForbidden();
        $this->assertDatabaseHas('assets', ['id' => $asset, 'deleted_at' => null]);
    }

    public function test_super_admin_bisa_menghapus_asset(): void
    {
        $asset = $this->makeAsset($this->locA, $this->admin->id);
        $this->actingAs($this->superAdmin())->delete(route('assets.destroy', $asset))->assertRedirect();
        $this->assertSoftDeleted('assets', ['id' => $asset]);
    }

    public function test_admin_tidak_bisa_transaksi_di_asset_wilayah_lain(): void
    {
        $other = $this->makeUser('admin', \DB::table('locations')->where('id', $this->locB)->value('region_id'), [$this->locB]);
        $asset = $this->makeAsset($this->locB, $other->id, 5);
        $this->actingAs($this->admin)->post(route('transactions.store'), [
            'type' => 'Keluar', 'asset_id' => $asset, 'quantity' => 1, 'trx_date' => now()->toDateString(),
        ])->assertStatus(403);
        $this->assertDatabaseHas('assets', ['id' => $asset, 'quantity' => 5]);
    }

    public function test_admin_tidak_bisa_membatalkan_transaksi(): void
    {
        $this->actingAs($this->admin)->post(route('transactions.void', 1), ['reason' => 'x'])->assertForbidden();
    }

    public function test_admin_tidak_bisa_menyetujui_atau_membuat_jadwal_pm(): void
    {
        $pm = $this->makePm($this->locA, [$this->admin->id]);
        $this->actingAs($this->admin)->delete(route('pm.destroy', $pm))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pm.store'), [])->assertForbidden();
        $this->assertDatabaseHas('pm_schedules', ['id' => $pm, 'status' => 'Terjadwal']);
    }

    public function test_detail_asset_tidak_memberi_tautan_hapus_untuk_admin(): void
    {
        $id = $this->makeAsset($this->locA, $this->admin->id);
        $row = \DB::table('assets')->where('id', $id)->first();
        $sub = \DB::table('sub_categories')->where('id', $row->sub_category_id)->first();
        $res = $this->actingAs($this->admin)->getJson(route('assets.detail', [
            'category' => $sub->category_id, 'region_id' => \DB::table('locations')->where('id', $this->locA)->value('region_id'),
            'sub_id' => $sub->id, 'unit' => 'Pcs',
        ]));
        $res->assertOk();
        $this->assertStringNotContainsString('"hapus":"', $res->getContent());
    }
}
