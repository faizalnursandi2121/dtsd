<?php

namespace Database\Seeders;

use App\Models\Checklist;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

/** WI-SD-001 beserta dua checklist contoh (satu selesai dengan 1 temuan NOK, satu masih draf). */
class WorkInstructionSeeder extends Seeder
{
    public function run(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();
        $admin = User::where('email', 'admin.jakarta@dtsd.local')->firstOrFail();
        $lokasi = Location::where('name', 'Kantor Pusat Jakarta')->firstOrFail();

        $wi = WiSd001Seeder::import($super->id);
        $steps = $wi->steps()->get();

        foreach ([0, 1] as $n) {
            $c = Checklist::create([
                'work_instruction_id' => $wi->id, 'user_id' => $admin->id, 'title' => $wi->title,
                'officer_name' => $admin->name, 'check_date' => now()->subDays(2 - $n)->toDateString(),
                'location_id' => $lokasi->id, 'status' => $n === 0 ? 'Selesai' : 'Draf',
                'conclusion' => $n === 0 ? 'Seluruh perangkat beroperasi normal; satu temuan tindak lanjut pada konektor.' : null,
            ]);
            foreach ($steps as $i => $s) {
                $result = null; $note = null;
                if ($n === 0) {
                    $result = $i === 24 ? 'NOK' : 'OK';
                    $note = $i === 24 ? 'Konektor RJ45 longgar, sudah diganti' : null;
                } elseif ($i < 10) {
                    $result = 'OK';
                }
                $c->items()->create(['position' => $i + 1, 'section' => $s->section, 'title' => $s->title, 'parameter' => $s->parameter,
                    'step_text' => $s->description, 'result' => $result, 'note' => $note]);
            }
        }
    }
}
