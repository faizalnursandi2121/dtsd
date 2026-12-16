<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Membersihkan teks "Periksa dan pastikan periksa dan pastikan ..." yang terulang pada langkah WI dan item checklist. */
return new class extends Migration {
    private function collapse(?string $s): ?string
    {
        if ($s === null || $s === '') {
            return $s;
        }

        return preg_replace('/(Periksa dan pastikan\s+)(periksa dan pastikan\s+)+/iu', '$1', $s);
    }

    private function stripPrefix(?string $s): ?string
    {
        if ($s === null || $s === '') {
            return $s;
        }
        $p = trim(preg_replace('/^(periksa dan pastikan\s+)+/iu', '', $s));

        return $p === '' ? $s : mb_strtoupper(mb_substr($p, 0, 1)).mb_substr($p, 1);
    }

    public function up(): void
    {
        foreach (['wi_steps' => 'description', 'checklist_items' => 'step_text'] as $table => $textCol) {
            DB::table($table)->orderBy('id')->chunkById(200, function ($rows) use ($table, $textCol) {
                foreach ($rows as $r) {
                    $new = ['parameter' => $this->stripPrefix($r->parameter), $textCol => $this->collapse($r->$textCol)];
                    if ($new['parameter'] !== $r->parameter || $new[$textCol] !== $r->$textCol) {
                        DB::table($table)->where('id', $r->id)->update($new);
                    }
                }
            });
        }
    }

    public function down(): void
    {
    }
};
