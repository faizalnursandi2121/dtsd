<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WorkInstruction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi WI-SD-001 (10 area, 78 item) dari database/data/wi_sd_001.json.
 * Aman dijalankan berulang: dokumen yang sama diperbarui, bukan digandakan. Checklist lama tidak disentuh.
 * Jalankan: php artisan db:seed --class=WiSd001Seeder
 */
class WiSd001Seeder extends Seeder
{
    public const DOC = 'WI-SD-001';

    public function run(): void
    {
        $super = User::where('role', 'super_admin')->orderBy('id')->firstOrFail();
        self::import($super->id);

        // Dua contoh lama diganti oleh dokumen resmi (checklist yang sudah ada tetap tersimpan)
        WorkInstruction::whereNull('doc_number')->whereIn('title', ['Pengecekan Access Point Down', 'Pengecekan Router Down'])->get()->each->delete();
    }

    public static function import(int $creatorId): WorkInstruction
    {
        $d = json_decode(file_get_contents(database_path('data/wi_sd_001.json')), true);
        $i = $d['info'];

        return DB::transaction(function () use ($d, $i, $creatorId) {
            $wi = WorkInstruction::withTrashed()->firstOrNew(['doc_number' => self::DOC]);
            $wi->fill([
                'title' => 'Preventive Maintenance Perangkat Jaringan, Kelistrikan, CCTV & Access Point',
                'category' => 'Preventive Maintenance',
                'description' => 'Panduan kerja standar Site Engineer untuk pemeriksaan, pemeliharaan, dan monitoring perangkat keamanan lokasi, kelistrikan, jaringan, CCTV, dan access point.',
                'revision' => '00', 'issued_on' => '2026-08-24', 'department' => 'Network Operation / Service Delivery',
                'purpose' => $i['0.1'], 'scope' => $i['0.2'], 'responsibility' => $i['0.3'], 'tools' => $i['0.4'], 'definitions' => $i['0.5'],
            ]);
            if (! $wi->exists) { $wi->created_by = $creatorId; }
            $wi->deleted_at = null;
            $wi->save();

            $wi->steps()->delete();
            $pos = 0;
            foreach ($d['sections'] as $s) {
                foreach ($s['items'] as $it) {
                    $wi->steps()->create(['position' => ++$pos, 'section' => $s['name'], 'title' => $it['title'],
                        'parameter' => \App\Http\Controllers\WorkInstructionController::cleanParameter((string) $it['parameter']), 'description' => preg_replace('/(Periksa dan pastikan\s+)(periksa dan pastikan\s+)+/iu', '\$1', (string) $it['description'])]);
                }
            }

            return $wi;
        });
    }
}
