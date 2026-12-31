<?php

namespace Tests\Feature;

use App\Support\PmFormRenderer;
use App\Support\PmForms;
use PHPUnit\Framework\TestCase;

class PmFormsTest extends TestCase
{
    public function test_semua_form_dapat_dirender_edit_dan_cetak(): void
    {
        foreach (PmForms::FORMS as $f) {
            $this->assertNotSame('', (new PmFormRenderer($f, [], [], 'edit'))->render());
            $this->assertStringContainsString(PmForms::meta($f)['no'], (new PmFormRenderer($f, [], [], 'print'))->render());
        }
    }

    public function test_sanitize_membuang_kunci_asing(): void
    {
        $k = array_key_first(PmForms::allowed('harian'));
        $out = PmForms::sanitize('harian', [$k => 'a', 'zzz' => 'b']);
        $this->assertArrayNotHasKey('zzz', $out);
    }

    public function test_slot_foto_dokumentasi_ada(): void
    {
        $this->assertNotEmpty(PmForms::photoSlots('dok_harian'));
        $this->assertNotEmpty(PmForms::photoSlots('dok_bulanan'));
    }
}
