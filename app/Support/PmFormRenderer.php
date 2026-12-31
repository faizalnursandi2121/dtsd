<?php

namespace App\Support;

/**
 * Membuat HTML formulir PM dari definisi PmForms.
 * mode 'edit'  : kolom isian (input HTML biasa, name="f[kunci]"), foto diunggah lewat JS ringan.
 * mode 'print' : tampilan statis untuk layar, cetak browser, dan PDF (hanya tabel + CSS sederhana agar cocok dengan dompdf).
 */
class PmFormRenderer
{
    private string $form;
    private array $data;
    private array $photos;
    private string $mode;
    private array $opt;
    private array $meta;

    public function __construct(string $form, array $data, array $photos, string $mode, array $opt = [])
    {
        $this->form = $form;
        $this->data = $data;
        $this->photos = $photos;
        $this->mode = $mode;
        $this->opt = $opt;
        $this->meta = PmForms::meta($form);
    }

    public static function e($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function edit(): bool
    {
        return $this->mode === 'edit';
    }

    private function val(string $k)
    {
        return $this->data[$k] ?? null;
    }

    private function str(string $k): string
    {
        $v = $this->data[$k] ?? '';

        return is_array($v) ? implode(', ', $v) : (string) $v;
    }

    // ------------------------------------------------------------------ dokumen
    public function render(): string
    {
        $h = '<div class="pmf '.($this->edit() ? 'edit' : 'print').'" data-form="'.self::e($this->form).'">';
        $h .= $this->header();
        foreach (PmForms::schema($this->form, $this->opt['cfg'] ?? null, ! empty($this->opt['tpledit'])) as $s) {
            $h .= '<div class="sec'.($s['pb'] && ! $this->edit() ? ' pb' : '').'">';
            if ($s['title'] !== '') {
                $at = isset($s['_cs']) ? ' data-cs="'.$s['_cs'].'"' : (isset($s['_si']) ? ' data-si="'.$s['_si'].'"'.(! empty($s['_lock']) ? ' data-lock="1"' : '') : '');
                $h .= '<div class="sech"'.$at.'>'.self::e($s['title']).'</div>';
            }
            foreach ($s['blocks'] as $b) {
                $h .= $this->block($b);
            }
            $h .= '</div>';
        }

        return $h.'</div>';
    }

    private function header(): string
    {
        $m = $this->meta;
        $logo = $this->opt['logo'] ?? null;
        $h = '<table class="hdr"><tr>';
        $h .= '<td class="hlogo">'.($logo ? '<img src="'.self::e($logo).'" alt="Comtronics" style="height:46px;width:auto">' : '<b>COMTRONICS</b>').'</td>';
        $h .= '<td class="htitle"><div class="co">PT COMTRONICS SYSTEMS</div><div class="tt">'.self::e($m['title']).'</div><div class="st">'.self::e($m['sub']).'<br>'.self::e($m['project']).'</div></td>';
        $h .= '<td class="hmeta"><div><span>No. Dokumen</span> : '.self::e($m['no']).'</div><div><span>Revisi / Edisi</span> : '.self::e($m['rev']).'</div><div><span>Frekuensi</span> : <b>'.self::e($m['freq']).'</b></div></td>';

        return $h.'</tr></table>';
    }

    // ------------------------------------------------------------------ blok
    private function block(array $b): string
    {
        return match ($b['type']) {
            'note' => '<div class="note '.self::e($b['cls']).'">'.self::e($b['text']).'</div>',
            'fields' => $this->fields($b),
            'inline' => $this->inline($b),
            'table' => $this->table($b),
            'checklist' => $this->checklist($b),
            'photos' => $this->photosBlock($b),
            'summary' => $this->summary($b),
            'sign' => $this->sign($b),
            'recap' => $this->recap($b),
            default => '',
        };
    }

    // ------------------------------------------------------------------ kontrol isian
    private function control(array $f, string $key, array $o = []): string
    {
        $t = $f['t'] ?? 'text';
        $opts = $f['o'] ?? [];
        $u = isset($f['u']) ? ' <span class="u">'.self::e($f['u']).'</span>' : '';
        $v = $this->val($key);
        $edit = $this->edit();
        $nameBase = 'f['.self::e($key).']';
        switch ($t) {
            case 'none':
                return '<span class="mut">—</span>';
            case 'diff':
                $a = $this->data[$o['prefix'].$f['a']] ?? null;
                $b = $this->data[$o['prefix'].$f['b']] ?? null;
                $r = (is_numeric($a) && is_numeric($b)) ? $this->fmt((float) $a - (float) $b) : '';

                return '<span class="diff" data-a="f['.self::e($o['prefix'].$f['a']).']" data-b="f['.self::e($o['prefix'].$f['b']).']">'.$r.'</span>'.($r !== '' ? $u : '');
            case 'pair':
                $a = $this->str($key.'_a');
                $b = $this->str($key.'_b');
                if ($edit) {
                    return '<input class="in n2" inputmode="decimal" name="f['.self::e($key.'_a').']" value="'.self::e($a).'"> / <input class="in n2" inputmode="decimal" name="f['.self::e($key.'_b').']" value="'.self::e($b).'">';
                }

                return '<span class="v">'.($a === '' ? '&nbsp;&nbsp;' : self::e($a)).'</span> / <span class="v">'.($b === '' ? '&nbsp;&nbsp;' : self::e($b)).'</span>';
            case 'radio':
                $stack = ! empty($f['stack']);
                $out = [];
                foreach ($opts as $op) {
                    $sel = $v === $op;
                    $out[] = $edit
                        ? '<label class="opt"><input type="radio" name="'.$nameBase.'" value="'.self::e($op).'"'.($sel ? ' checked' : '').'> '.self::e($op).'</label>'
                        : '<span class="opt"><span class="cb">'.($sel ? '☒' : '☐').'</span> '.self::e($op).'</span>';
                }

                return implode($stack ? '<br>' : ' ', $out);
            case 'checks':
                $sel = is_array($v) ? $v : [];
                $stack = ! empty($f['stack']) || ! empty($f['cols2']);
                $out = [];
                foreach ($opts as $op) {
                    $on = in_array($op, $sel, true);
                    $c = $edit
                        ? '<label class="opt"><input type="checkbox" name="'.$nameBase.'[]" value="'.self::e($op).'"'.($on ? ' checked' : '').'> '.self::e($op).'</label>'
                        : '<span class="opt"><span class="cb">'.($on ? '☒' : '☐').'</span> '.self::e($op).'</span>';
                    $out[] = ! empty($f['cols2']) ? '<span class="opt2">'.$c.'</span>' : $c;
                }

                return ! empty($f['cols2']) ? implode('', $out) : implode(! empty($f['stack']) ? '<br>' : ' ', $out);
            case 'check':
                $on = $v === '1';

                return $edit ? '<input type="checkbox" name="'.$nameBase.'" value="1"'.($on ? ' checked' : '').'>' : '<span class="cb">'.($on ? '☒' : '☐').'</span>';
            case 'textarea':
                return $edit ? '<textarea class="in ta" rows="2" maxlength="3000" name="'.$nameBase.'">'.self::e($this->str($key)).'</textarea>' : '<div class="vt">'.($this->str($key) === '' ? '&nbsp;' : nl2br(self::e($this->str($key)))).'</div>';
            case 'date':
                $raw = $this->str($key);
                if ($edit) {
                    return '<input class="in" type="date" name="'.$nameBase.'" value="'.self::e($raw).'">';
                }
                $d = $raw !== '' ? \DateTime::createFromFormat('Y-m-d', $raw) : null;

                return '<span class="v">'.($d ? $d->format('d/m/Y') : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;').'</span>';
            case 'time':
                return $edit ? '<input class="in" type="time" name="'.$nameBase.'" value="'.self::e($this->str($key)).'">' : '<span class="v">'.($this->str($key) === '' ? '&nbsp;&nbsp;&nbsp;&nbsp;' : self::e($this->str($key))).'</span>'.($this->str($key) !== '' ? ' WIB' : '');
            case 'number':
                return $edit ? '<input class="in num" inputmode="decimal" name="'.$nameBase.'" value="'.self::e($this->str($key)).'">'.$u : '<span class="v">'.($this->str($key) === '' ? '&nbsp;&nbsp;&nbsp;&nbsp;' : self::e($this->str($key))).'</span>'.($this->str($key) !== '' ? $u : '');
            default:
                return $edit ? '<input class="in" type="text" maxlength="300" name="'.$nameBase.'" value="'.self::e($this->str($key)).'">' : '<span class="v">'.($this->str($key) === '' ? '&nbsp;' : self::e($this->str($key))).'</span>';
        }
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') ?: '0';
    }

    // ------------------------------------------------------------------ fields / inline
    private function fields(array $b): string
    {
        $items = $b['items'];
        $cols = $b['cols'] ?? 1;
        $h = '<table class="fl">';
        foreach (array_chunk($items, $cols) as $row) {
            $h .= '<tr>';
            foreach ($row as $f) {
                $h .= '<td class="lb" style="width:'.($cols === 2 ? 20 : 26).'%">'.self::e($f['l']).'</td><td class="vl" style="width:'.($cols === 2 ? 30 : 74).'%">'.$this->control($f, $f['k']).'</td>';
            }
            if (count($row) < $cols) {
                $h .= '<td class="lb"></td><td class="vl"></td>';
            }
            $h .= '</tr>';
        }

        return $h.'</table>';
    }

    private function inline(array $b): string
    {
        $parts = [];
        foreach ($b['items'] as $f) {
            $parts[] = '<span class="il"><b>'.self::e($f['l']).':</b> '.$this->control($f, $f['k']).'</span>';
        }

        return '<div class="inline'.(! empty($b['strong']) ? ' strong' : '').'">'.implode(' &nbsp;&nbsp; ', $parts).'</div>';
    }

    // ------------------------------------------------------------------ tabel
    private function table(array $b): string
    {
        $k = $b['k'];
        $cols = $b['cols'];
        $dyn = $b['dyn'] ?? null;
        $edit = $this->edit();
        $num = empty($b['nonum']);
        $rows = [];
        $n = null;
        if ($dyn) {
            $n = $this->dynN($k, $dyn);
            $count = $edit ? $dyn['max'] : $n;
            for ($i = 1; $i <= $count; $i++) {
                $rows[] = ['k' => (string) $i, 'l' => $dyn['prefix'] !== '' ? $dyn['prefix'].str_pad((string) $i, $dyn['pad'], '0', STR_PAD_LEFT) : '', 'hidden' => $edit && $i > $n, 'i' => $i];
            }
        } else {
            $rows = $b['rows'];
        }
        $hasLabel = (bool) array_filter($rows, fn ($r) => ($r['l'] ?? '') !== '') || ($dyn && $dyn['prefix'] !== '');
        $h = ($edit ? '<div class="tblwrap">' : '').'<table class="gd" data-block="'.self::e($k).'">';
        $h .= '<thead><tr>'.($num ? '<th style="width:4%">No</th>' : '').($hasLabel ? '<th>'.self::e($b['lh'] ?? '').'</th>' : '');
        foreach ($cols as $c) {
            $h .= '<th'.(isset($c['w']) ? ' style="width:'.$c['w'].'%"' : '').'>'.self::e($c['l']).'</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($rows as $idx => $r) {
            $h .= '<tr'.(! empty($r['hidden']) ? ' class="dynrow" hidden' : ($dyn ? ' class="dynrow"' : '')).($dyn ? ' data-i="'.$r['i'].'"' : '').'>';
            if ($num) {
                $h .= '<td class="c">'.($idx + 1).'</td>';
            }
            if ($hasLabel) {
                $lab = self::e($r['l'] ?? '');
                if (! empty($r['ltext'])) {
                    $lab = self::e($r['l'] ?? '').' '.$this->control(['t' => 'text'], $k.'.'.$r['k'].'.'.$r['ltext']);
                }
                $h .= '<td class="lbl"'.(isset($r['_p']) ? ' data-p="'.self::e($r['_p']).'"' : '').'>'.$lab.'</td>';
            }
            foreach ($cols as $c) {
                $cc = array_merge($c, $r['ov'][$c['k']] ?? []);
                $key = $k.'.'.$r['k'].'.'.$c['k'];
                $h .= '<td class="'.(in_array($cc['t'], ['check', 'none', 'diff'], true) ? 'c' : '').'">'.$this->control($cc, $key, ['prefix' => $k.'.'.$r['k'].'.']).'</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</tbody></table>'.($edit ? '</div>' : '');
        if ($dyn && $edit) {
            $h .= '<div class="addwrap"><input type="hidden" name="f['.self::e($k).'._n]" value="'.$n.'" class="nval"><button type="button" class="addrow" data-block="'.self::e($k).'" data-max="'.$dyn['max'].'">+ Tambah baris</button></div>';
        }

        return $h;
    }

    private function dynN(string $k, array $dyn): int
    {
        $slots = array_keys($this->photos);

        return PmForms::dynCount($k, $dyn, $this->data, $slots);
    }

    // ------------------------------------------------------------------ checklist OK/NOK/N/A
    private function checklist(array $b): string
    {
        $k = $b['k'];
        $edit = $this->edit();
        $h = ($edit ? '<div class="tblwrap">' : '').'<table class="gd cl"><thead><tr><th style="width:5%">No</th><th style="width:24%">Item Pemeriksaan</th><th style="width:30%">Kriteria Normal / Standar</th><th style="width:5%">OK</th><th style="width:5%">NOK</th><th style="width:5%">N/A</th><th>'.self::e($b['notehead'] ?? 'Nilai / Catatan Singkat').'</th></tr></thead><tbody>';
        foreach ($b['groups'] as $g) {
            $h .= '<tr class="grp"><td colspan="7">'.self::e($g['t']).'</td></tr>';
            foreach ($g['items'] as $it) {
                $key = $k.'.'.$it['k'];
                $v = $this->val($key);
                $h .= '<tr><td class="c">'.self::e($it['k']).'</td><td'.(isset($it['_p']) ? ' data-p="'.self::e($it['_p']).'"' : '').'>'.self::e($it['i']).'</td><td>'.self::e($it['c']).'</td>';
                foreach (['ok', 'nok', 'na'] as $o) {
                    $on = $v === $o;
                    $h .= '<td class="c">'.($edit ? '<input type="radio" name="f['.self::e($key).']" value="'.$o.'"'.($on ? ' checked' : '').'>' : '<span class="cb">'.($on ? '☒' : '☐').'</span>').'</td>';
                }
                $h .= '<td>'.$this->control(['t' => 'text'], $key.'.n').'</td></tr>';
            }
        }

        return $h.'</tbody></table>'.($edit ? '</div>' : '');
    }

    // ------------------------------------------------------------------ foto
    private function photosBlock(array $b): string
    {
        $cols = $b['cols'] ?? 1;
        $small = ! empty($b['small']);
        $items = $b['items'] ?? [];
        $edit = $this->edit();
        if (isset($b['dyn'])) {
            $d = $b['dyn'];
            $n = $this->dynN($d['k'], $d);
            $items = [];
            for ($i = 1; $i <= ($edit ? $d['max'] : $n); $i++) {
                $items[] = ['k' => $d['k'].'_'.$i, 'l' => $d['prefix'].str_pad((string) $i, $d['pad'], '0', STR_PAD_LEFT), 'hint' => $d['hint'], 'fp' => $d['k'].'.'.$i, 'f' => $d['f'], 'dynrow' => $i, 'hidden' => $edit && $i > $n, 'dk' => $d['k']];
            }
        }
        $out = '';
        foreach (array_chunk($items, $cols) as $chunk) {
            $vis = array_filter($chunk, fn ($it) => empty($it['hidden']));
            $allHidden = ! $vis;
            // slot sementara tersembunyi (hanya mode isi) atau slot opsional kosong (mode cetak)
            if (! $edit) {
                $chunk = array_values(array_filter($chunk, fn ($it) => ! (! empty($it['hideif']) && ! $this->itemFilled($it))));
                if (! $chunk) {
                    continue;
                }
            }
            $out .= '<table class="pg'.($allHidden ? ' dynrow' : '').'" '.($allHidden ? 'hidden ' : '').'data-block="'.self::e($items[0]['dk'] ?? '').'"><tr>';
            foreach ($chunk as $it) {
                $out .= '<td class="pc" style="width:'.floor(100 / $cols).'%"'.(! empty($it['hidden']) ? ' hidden' : '').(! empty($it['dynrow']) ? ' data-i="'.$it['dynrow'].'"' : '').'>'.$this->photoCell($it, $cols, $small).'</td>';
            }
            for ($i = count($chunk); $i < $cols; $i++) {
                $out .= '<td class="pc" style="width:'.floor(100 / $cols).'%"></td>';
            }
            $out .= '</tr></table>';
        }
        if (isset($b['dyn']) && $edit) {
            $d = $b['dyn'];
            $out .= '<div class="addwrap"><input type="hidden" name="f['.self::e($d['k']).'._n]" value="'.$this->dynN($d['k'], $d).'" class="nval"><button type="button" class="addrow" data-block="'.self::e($d['k']).'" data-max="'.$d['max'].'" data-photos="1">+ Tambah slot '.self::e(rtrim($d['prefix'], ' #')).'</button></div>';
        }

        return $out;
    }

    private function itemFilled(array $it): bool
    {
        if (isset($this->photos[$it['k']])) {
            return true;
        }
        foreach ($it['f'] ?? [] as $f) {
            $v = $this->data[($it['fp'] ?? $it['k']).'.'.$f['k']] ?? null;
            if ($v !== null && $v !== '' && $v !== []) {
                return true;
            }
        }

        return false;
    }

    private function photoCell(array $it, int $cols, bool $small): string
    {
        $slot = $it['k'];
        $fp = $it['fp'] ?? $slot;
        $edit = $this->edit();
        $maxW = [1 => 660, 2 => 320, 3 => 205][$cols] ?? 320;
        $maxH = ! empty($it['tall']) ? 250 : ($small ? 120 : ($cols === 1 ? 300 : ($cols === 2 ? 190 : 170)));
        $ph = $this->photos[$slot] ?? null;
        $h = '<div class="ptitle"'.(isset($it['_p']) ? ' data-p="'.self::e($it['_p']).'"' : '').'>'.self::e($it['l']).'</div><div class="pbox" data-slot="'.self::e($slot).'" style="min-height:'.round($maxH * 0.55).'px">';
        if ($edit) {
            $h .= '<div class="pimgwrap">'.($ph ? '<img src="'.self::e($ph['url']).'" alt="" style="max-width:100%;max-height:'.$maxH.'px">' : '<span class="mut ph-empty">'.self::e($it['hint'] ?? 'Belum ada foto').'</span>').'</div>';
            $h .= '<div class="pbtn"><label class="btn pick">'.($ph ? 'Ganti foto' : 'Pilih / ambil foto').'<input type="file" accept="image/jpeg,image/png,image/webp" class="pfile" hidden></label>'
                .'<button type="button" class="btn del pdel"'.($ph ? '' : ' hidden').'>Hapus</button><span class="pstat"></span></div>';
        } elseif ($ph && ! empty($ph['src'])) {
            [$w, $hh] = $this->fit($ph['w'] ?? 800, $ph['h'] ?? 450, $maxW, $maxH);
            $h .= '<img src="'.self::e($ph['src']).'" width="'.$w.'" height="'.$hh.'" alt="">';
        } else {
            $h .= '<div class="pempty" style="height:'.round($maxH * 0.5).'px">[ Foto tidak dilampirkan ]</div>';
        }
        $h .= '</div>';
        if ($edit && ! empty($it['hint'])) {
            $h .= '<div class="phint">'.self::e($it['hint']).'</div>';
        }
        foreach ($it['f'] ?? [] as $f) {
            $h .= '<div class="pf"><b>'.self::e($f['l']).':</b> '.$this->control($f, $fp.'.'.$f['k']).'</div>';
        }

        return $h;
    }

    private function fit(int|float $w, int|float $h, int $maxW, int $maxH): array
    {
        $w = max(1, $w);
        $h = max(1, $h);
        $r = min($maxW / $w, $maxH / $h);

        return [max(1, (int) round($w * $r)), max(1, (int) round($h * $r))];
    }

    // ------------------------------------------------------------------ ringkasan kelengkapan, tanda tangan, rekap
    private function summary(array $b): string
    {
        $h = '<table class="gd sm"><thead><tr><th colspan="2">'.self::e($b['title']).'</th></tr></thead><tbody>';
        foreach (array_chunk($b['items'], 2) as $pair) {
            $h .= '<tr>';
            foreach ($pair as $it) {
                $slots = $it[1];
                $ok = count(array_filter($slots, fn ($s) => isset($this->photos[$s]))) === count($slots);
                $h .= '<td><span class="cb">'.($ok ? '☒' : '☐').'</span> '.self::e($it[0]).(! empty($it['optional']) ? ' <i class="mut">(bila ada)</i>' : '').'</td>';
            }
            if (count($pair) < 2) {
                $h .= '<td></td>';
            }
            $h .= '</tr>';
        }

        return $h.'</tbody></table>';
    }

    private function sign(array $b): string
    {
        $k = $b['k'];
        $w = floor(100 / count($b['cols']));
        $h = '<table class="sg"><tr>';
        foreach ($b['cols'] as $i => $c) {
            $h .= '<td style="width:'.$w.'%"><div class="sgt">'.self::e($c['t']).'</div><div class="sgr"><b>'.self::e($c['r']).'</b></div>'.$this->sigBox(PmForms::signSlot($k, $i + 1), $c['r']);
            $h .= '';
            $h .= '<div>( '.$this->control(['t' => 'text'], $k.'.'.($i + 1).'.nama').' )</div><div class="mut sgs">'.self::e($c['s']).'</div>';
            $h .= '<div class="sgd">Tgl: '.$this->control(['t' => 'date'], $k.'.'.($i + 1).'.tgl').($b['time'] ? ' Jam: '.$this->control(['t' => 'time'], $k.'.'.($i + 1).'.jam') : '').'</div></td>';
        }

        return $h.'</tr></table>';
    }

    /** Kotak tanda tangan: unggah gambar (mode isi) / tampilkan gambar (mode cetak), di atas nama. */
    private function sigBox(string $slot, string $who): string
    {
        $ph = $this->photos[$slot] ?? null;
        if (! $this->edit()) {
            if ($ph && ! empty($ph['src'])) {
                [$w, $hh] = $this->fit($ph['w'] ?? 300, $ph['h'] ?? 100, 150, 48);

                return '<div class="sgbox"><img src="'.self::e($ph['src']).'" width="'.$w.'" height="'.$hh.'" alt="Tanda tangan"></div>';
            }

            return '<div class="sgbox"></div>';
        }
        $h = '<div class="sgbox pbox" data-slot="'.self::e($slot).'"><div class="pimgwrap">'.($ph ? '<img src="'.self::e($ph['url']).'" alt="" style="max-width:100%;max-height:60px">' : '<span class="mut ph-empty">Belum ada tanda tangan</span>').'</div>';
        $h .= '<div class="pbtn"><label class="btn pick">'.($ph ? 'Ganti TTD' : 'Unggah tanda tangan').'<input type="file" accept="image/jpeg,image/png,image/webp" class="pfile" hidden></label>'
            .'<button type="button" class="btn del pdel"'.($ph ? '' : ' hidden').'>Hapus</button><span class="pstat"></span></div></div>';

        return $h;
    }

    private function recap(array $b): string
    {
        $parts = [];
        foreach ($b['items'] as $it) {
            $t = PmForms::tally($this->data, $it[1], $it[2]);
            $parts[] = '<b>'.self::e($it[0]).'</b> — Total diuji: '.$t['total'].' | OK: '.$t['ok'].' | NOK: '.$t['nok'];
        }

        return '<div class="inline strong">'.implode('<br>', $parts).(! empty($b['paraf']) ? ' &nbsp;|&nbsp; Paraf EOS: ____________' : '').'</div>';
    }

    // ------------------------------------------------------------------ CSS & JS
    public static function css(): string
    {
        return <<<'CSS'
.pmf{font-family:DejaVu Sans,Arial,sans-serif;font-size:8px;color:#1e293b;line-height:1.35}
.pmf table{width:100%;border-collapse:collapse}
.pmf .hdr{margin-bottom:8px;table-layout:fixed}
.pmf .hlogo{width:19%;background:#fff;border:1px solid #cbd5e1;text-align:center;vertical-align:middle;padding:4px}
.pmf .htitle{width:49%;background:#14284b;color:#fff;padding:7px 9px;vertical-align:top}
.pmf .hmeta{width:32%;background:#14284b;color:#fff;padding:7px 9px;vertical-align:top;border-left:1px solid #3b5a8a;font-size:7.5px}
.pmf .hmeta span{display:inline-block;width:70px;font-weight:bold}
.pmf .co{font-size:6.5px;color:#9fb6dd;letter-spacing:.5px;font-weight:bold}
.pmf .tt{font-size:12px;font-weight:bold;margin:2px 0}
.pmf .st{font-size:7px;color:#cfdcf2}
.pmf .sec{margin-bottom:8px}
.pmf .pb{page-break-before:always}
.pmf .sech{background:#e8eef8;color:#14284b;font-weight:bold;font-size:9px;padding:4px 6px;border-left:4px solid #14284b;margin:8px 0 4px}
.pmf .note{padding:4px 6px;margin:3px 0;font-size:7.4px}
.pmf .note.info{background:#eaf3ff;border:1px solid #b9d3f5}
.pmf .note.sub{font-weight:bold;color:#14284b;border-bottom:1px solid #14284b;padding:3px 0;margin-top:8px;font-size:8.4px}
.pmf .note.plain{color:#475569;font-style:italic}
.pmf table.fl td{border:1px solid #cbd5e1;padding:3px 5px;vertical-align:middle}
.pmf table.fl td.lb{background:#f1f5f9;color:#334155;font-weight:bold}
.pmf table.gd{table-layout:fixed;margin:3px 0}
.pmf table.gd th{background:#14284b;color:#fff;padding:3px 3px;font-size:7px;text-align:center;border:1px solid #14284b;vertical-align:middle}
.pmf table.gd td{border:1px solid #cbd5e1;padding:2px 3px;vertical-align:middle;word-wrap:break-word}
.pmf table.gd td.c{text-align:center}
.pmf table.gd td.lbl{background:#f8fafc;font-weight:bold}
.pmf table.gd tr{page-break-inside:avoid}
.pmf table.gd thead{display:table-header-group}
.pmf tr.grp td{background:#dbe6f5;font-weight:bold;color:#14284b}
.pmf .inline{padding:4px 6px;border:1px solid #cbd5e1;background:#f8fafc;margin:3px 0}
.pmf .inline.strong{border:2px solid #14284b;font-size:8.5px;background:#fff}
.pmf .opt{white-space:nowrap;margin-right:6px}
.pmf .opt2{display:inline-block;width:49%;white-space:normal}
.pmf .cb{font-size:10px;line-height:1}
.pmf .v{border-bottom:1px dotted #64748b;display:inline-block;min-width:22px}
.pmf .vt{border-bottom:1px dotted #64748b;min-height:14px}
.pmf .u,.pmf .mut{color:#64748b}
.pmf .pg{table-layout:fixed;margin:4px 0;page-break-inside:avoid;break-inside:avoid}.pmf .pc{break-inside:avoid}
.pmf .pc{vertical-align:top;border:1px solid #cbd5e1;padding:0}
.pmf .ptitle{background:#14284b;color:#fff;padding:3px 5px;font-weight:bold;font-size:7.4px}
.pmf .pbox{text-align:center;padding:4px;background:#fff}
.pmf .pbox img{border:1px solid #e2e8f0}
.pmf .pempty{border:1px dashed #94a3b8;color:#94a3b8;padding-top:20%;text-align:center;font-size:7px}
.pmf .phint{font-size:6.8px;color:#64748b;padding:2px 5px;font-style:italic}
.pmf .pf{padding:1px 5px;font-size:7.4px}
.pmf table.sg td{border:1px solid #cbd5e1;text-align:center;padding:6px;vertical-align:top;page-break-inside:avoid}
.pmf .sgbox{min-height:40px;text-align:center}
.pmf .sgbox img{display:inline-block}
.pmf.edit .sgbox .pimgwrap{min-height:44px}
.pmf.edit .sgbox .pimgwrap img{max-height:60px !important}
.pmf .sgt{font-weight:bold}
.pmf .sgs{font-size:6.8px}
.pmf .sgd{margin-top:4px;font-size:7.4px}
.pmf table.sm td{border:1px solid #cbd5e1;padding:3px 5px}
/* mode isian */
.pmf.edit{font-size:12px;max-width:100%}
.pmf.edit .in{border:1px solid #cbd5e1;border-radius:4px;padding:3px 5px;font:inherit;width:100%;box-sizing:border-box;background:#fff;min-width:44px}
.pmf.edit .in:focus{outline:2px solid #93c5fd;border-color:#2563eb}
.pmf.edit .in.num{width:72px}.pmf.edit .in.n2{width:48px}.pmf.edit .ta{resize:vertical}
.pmf.edit table.gd th,.pmf.edit table.fl td,.pmf.edit table.gd td{font-size:11px}
.pmf.edit table.gd th{font-size:10.5px}
.pmf.edit .tblwrap{overflow-x:auto}.pmf.edit table.gd{min-width:780px}
.pmf.edit .opt{display:inline-block;margin:1px 8px 1px 0}
.pmf.edit .btn{display:inline-block;border:1px solid #94a3b8;border-radius:6px;padding:4px 9px;font-size:11px;background:#fff;cursor:pointer;color:#14284b}
.pmf.edit .btn.del{color:#b91c1c;border-color:#fca5a5}
.pmf.edit .addrow{border:1px dashed #2563eb;color:#1d4ed8;background:#eff6ff;border-radius:6px;padding:5px 10px;font-size:11px;cursor:pointer;margin:4px 0}
.pmf.edit .pimgwrap{min-height:80px;display:flex;align-items:center;justify-content:center}
.pmf.edit .pimgwrap img{border:1px solid #e2e8f0}
.pmf.edit .pbtn{margin-top:4px}
.pmf.edit .pstat{font-size:10px;color:#64748b;margin-left:6px}
.pmf.edit .phint{font-size:10px}.pmf.edit .pf .in{width:auto;min-width:130px}.pmf.edit .pf .in.num{min-width:0;width:80px}.pmf.edit .pf b{display:inline-block;min-width:92px}
.pmf [hidden]{display:none !important}
CSS;
    }

    public static function script(): string
    {
        return <<<'JS'
(function () {
  var root = document.querySelector('.pmf.edit'); if (!root) return;
  // input pada baris tersembunyi dinonaktifkan agar tidak ikut terkirim (batas max_input_vars PHP)
  function sync() { root.querySelectorAll('input,select,textarea').forEach(function (el) { if (el.classList.contains('nval') || el.classList.contains('pfile')) return; el.disabled = !!el.closest('[hidden]'); }); }
  sync();
  // tambah baris / slot dinamis
  root.addEventListener('click', function (e) {
    var b = e.target.closest('.addrow'); if (!b) return;
    var blk = b.getAttribute('data-block'), max = +b.getAttribute('data-max');
    var wrap = b.closest('.addwrap'), nv = wrap.querySelector('.nval'), n = +nv.value;
    if (n >= max) return; n++; nv.value = n;
    root.querySelectorAll('[data-block="' + blk + '"] [data-i="' + n + '"], [data-block="' + blk + '"] tr[data-i="' + n + '"]').forEach(function (el) { el.hidden = false; var t = el.closest('table.pg'); if (t) t.hidden = false; });
    root.querySelectorAll('table.pg[data-block="' + blk + '"] td[data-i="' + n + '"]').forEach(function (el) { el.hidden = false; el.closest('table.pg').hidden = false; });
    if (n >= max) b.hidden = true;
    sync();
  });
  // klik ulang radio = batal pilih
  root.addEventListener('mousedown', function (e) { var r = e.target; if (r.type === 'radio') r._was = r.checked; });
  root.addEventListener('click', function (e) { var r = e.target; if (r.type === 'radio' && r._was) { r.checked = false; r._was = false; } });
  // selisih otomatis
  function diffs() {
    root.querySelectorAll('.diff').forEach(function (s) {
      var a = root.querySelector('[name="' + s.dataset.a + '"]'), b = root.querySelector('[name="' + s.dataset.b + '"]');
      var x = a ? parseFloat(String(a.value).replace(',', '.')) : NaN, y = b ? parseFloat(String(b.value).replace(',', '.')) : NaN;
      s.textContent = (isNaN(x) || isNaN(y)) ? '' : String(Math.round((x - y) * 10000) / 10000);
    });
  }
  root.addEventListener('input', diffs);
  // unggah / hapus foto per slot
  var cfg = root.closest('[data-upload]') || root; var up = cfg.getAttribute('data-upload'), csrf = cfg.getAttribute('data-csrf');
  root.addEventListener('change', function (e) {
    var inp = e.target; if (!inp.classList.contains('pfile') || !inp.files.length) return;
    var box = inp.closest('.pbox'), slot = box.getAttribute('data-slot'), st = box.querySelector('.pstat');
    var fd = new FormData(); fd.append('photo', inp.files[0]); fd.append('slot', slot); fd.append('_token', csrf);
    st.textContent = 'Mengunggah...';
    fetch(up, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { st.textContent = (x.j && (x.j.message || (x.j.errors && Object.values(x.j.errors)[0][0]))) || 'Gagal mengunggah'; return; }
        var w = box.querySelector('.pimgwrap'); w.innerHTML = '<img alt="" style="max-width:100%;max-height:260px" src="' + x.j.url + '?t=' + Date.now() + '">';
        box.querySelector('.pdel').hidden = false; box.querySelector('.pick').firstChild.nodeValue = 'Ganti foto'; st.textContent = 'Tersimpan';
      }).catch(function () { st.textContent = 'Gagal mengunggah'; });
    inp.value = '';
  });
  root.addEventListener('click', function (e) {
    var d = e.target.closest('.pdel'); if (!d) return;
    var box = d.closest('.pbox'), slot = box.getAttribute('data-slot'), st = box.querySelector('.pstat');
    if (!confirm('Hapus foto ini?')) return;
    var fd = new FormData(); fd.append('slot', slot); fd.append('_token', csrf); fd.append('_method', 'DELETE');
    fetch(up, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) { st.textContent = 'Gagal menghapus'; return; }
      box.querySelector('.pimgwrap').innerHTML = '<span class="mut ph-empty">Belum ada foto</span>'; d.hidden = true; box.querySelector('.pick').firstChild.nodeValue = 'Pilih / ambil foto'; st.textContent = '';
    });
  });
  diffs();
})();
JS;
    }
}
