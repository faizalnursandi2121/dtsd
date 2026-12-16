<?php

namespace App\Support;

/**
 * Mengelompokkan baris (langkah WI / item checklist) per area pemeriksaan.
 * Nomor area mengikuti urutan kemunculan; nomor item mulai dari 1 pada tiap area (1.1, 1.2, ... 2.1, ...).
 * Baris lama tanpa area ditampilkan sebagai satu kelompok tanpa judul, bernomor "{prefix}.{posisi}" atau posisi saja.
 */
class SectionGroups
{
    /** @return array<int, array{number:?int, name:?string, rows:array<int, array{no:string, row:mixed}>}> */
    public static function make($rows, ?string $legacyPrefix = null): array
    {
        $groups = [];
        $idx = -1;
        $secNo = 0;
        $last = '__none__';
        foreach ($rows as $r) {
            $name = $r->section ?: null;
            if ($name !== $last) {
                $last = $name;
                $idx++;
                $fixed = $r->section_no ?? null;
                $groups[$idx] = ['number' => $name ? ($fixed ?: ++$secNo) : null, 'name' => $name, 'rows' => []];
            }
            $n = count($groups[$idx]['rows']) + 1;
            $no = $name ? $groups[$idx]['number'].'.'.$n : ($legacyPrefix ? $legacyPrefix.'.'.$r->position : (string) $r->position);
            $groups[$idx]['rows'][] = ['no' => $no, 'row' => $r];
        }

        return $groups;
    }
}
