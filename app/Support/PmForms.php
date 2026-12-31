<?php

namespace App\Support;

/**
 * Definisi keempat formulir PM (Harian, Dokumentasi Harian, Bulanan, Dokumentasi Bulanan).
 * Satu definisi dipakai untuk tampilan isian, cetak, PDF, dan validasi sisi server.
 *
 * Kunci data bersifat datar (string bertitik), mis. "dev.router.status", "ap.3.rssi".
 */
class PmForms
{
    public const FORMS = ['harian', 'dok_harian', 'bulanan', 'dok_bulanan'];

    /** Jenis laporan => [dokumen utama, dokumen dokumentasi]. */
    public const DOCS = ['harian' => ['harian', 'dok_harian'], 'bulanan' => ['bulanan', 'dok_bulanan']];

    private static array $allowedCache = [];

    public static function meta(string $form): array
    {
        return [
            'harian' => [
                'title' => 'FORM PREVENTIVE MAINTENANCE HARIAN', 'sub' => 'Monitoring Harian Status Perangkat, Traffic Link, Situs Kritis & Infrastruktur',
                'project' => 'Project Sekolah Rakyat (Kemensos RI)', 'no' => 'FORM-PM-DAILY-SR-01', 'rev' => '01', 'freq' => 'HARIAN (DAILY)',
                'footer' => 'FORM-PM-DAILY-SR-01 (Rev. 01) • Preventive Maintenance Harian — Sekolah Rakyat', 'short' => 'Form PM Harian',
            ],
            'dok_harian' => [
                'title' => 'FORM BUKTI DOKUMENTASI HARIAN', 'sub' => 'Lampiran Monitoring Remote', 'project' => 'Project Sekolah Rakyat (Kemensos RI)',
                'no' => 'FORM-PM-DAILY-SR-01-DOK', 'rev' => '02', 'freq' => 'Acuan: FORM-PM-DAILY-SR-01 (Bag. 7B)',
                'footer' => 'FORM-PM-DAILY-SR-01-DOK (Rev. 02) • Dokumentasi PM Harian (Remote & Rack) — Sekolah Rakyat', 'short' => 'Dokumentasi Harian',
            ],
            'bulanan' => [
                'title' => 'FORM PREVENTIVE MAINTENANCE BULANAN', 'sub' => 'Audit Aset Perangkat, Inspeksi Mendalam, Uji Performa & Checklist Per AP/Outlet',
                'project' => 'Project Sekolah Rakyat (Kemensos RI)', 'no' => 'FORM-PM-MONTHLY-SR-01', 'rev' => '01', 'freq' => 'BULANAN',
                'footer' => 'FORM-PM-MONTHLY-SR-01 (Rev. 01) • Preventive Maintenance Bulanan — Sekolah Rakyat', 'short' => 'Form PM Bulanan',
            ],
            'dok_bulanan' => [
                'title' => 'FORM BUKTI DOKUMENTASI BULANAN', 'sub' => 'Lampiran Audit Inventaris, Tren Performa, Rack/UPS, Per AP, Per Outlet & Opsi FO',
                'project' => 'Project Sekolah Rakyat (Kemensos RI)', 'no' => 'FORM-PM-MONTHLY-SR-01-DOK', 'rev' => '01', 'freq' => 'Acuan: FORM-PM-MONTHLY-SR-01',
                'footer' => 'FORM-PM-MONTHLY-SR-01-DOK (Rev. 01) • Bukti Dokumentasi PM Bulanan — Sekolah Rakyat', 'short' => 'Dokumentasi Bulanan',
            ],
        ][$form];
    }

    // ---------------------------------------------------------------- pembangun kecil
    private static function f(string $k, string $l, string $t = 'text', array $o = [], array $x = []): array
    {
        return ['k' => $k, 'l' => $l, 't' => $t, 'o' => $o] + $x;
    }

    private static function c(string $k, string $l, string $t = 'text', array $o = [], array $x = []): array
    {
        return ['k' => $k, 'l' => $l, 't' => $t, 'o' => $o] + $x;
    }

    private static function note(string $text, string $cls = 'plain'): array
    {
        return ['type' => 'note', 'text' => $text, 'cls' => $cls];
    }

    private static function sec(string $title, array $blocks, bool $pb = false): array
    {
        return ['title' => $title, 'blocks' => $blocks, 'pb' => $pb];
    }

    private static function sign(string $k, array $cols, bool $time = false): array
    {
        return ['type' => 'sign', 'k' => $k, 'cols' => $cols, 'time' => $time];
    }

    // ---------------------------------------------------------------- skema
    /**
     * Skema formulir. $cfg = konfigurasi template: ['hide' => [form => [indeks bagian]], 'extra' => [form => [item pemeriksaan tambahan]]].
     * Tanpa $cfg (atau kosong) = formulir standar lengkap.
     */
    public static function schema(string $form, ?array $cfg = null, bool $annot = false): array
    {
        $s = match ($form) {
            'harian' => self::harian(),
            'dok_harian' => self::dokHarian(),
            'bulanan' => self::bulanan(),
            'dok_bulanan' => self::dokBulanan(),
        };
        if (! $cfg && ! $annot) {
            return $s;
        }
        $cfg = $cfg ?? [];
        $hide = array_map('intval', (array) ($cfg['hide'][$form] ?? []));
        $items = (array) ($cfg['items'][$form] ?? []);
        $adds = (array) ($cfg['add'][$form] ?? []);
        $titles = (array) ($cfg['title'][$form] ?? []);
        $out = [];
        foreach ($s as $i => $sec) {
            if (in_array($i, $hide, true) && ! self::locked($form, $i, $s)) {
                continue;
            }
            if (isset($titles[$i]) && is_string($titles[$i]) && trim($titles[$i]) !== '' && $sec['title'] !== '') {
                $sec['title'] = mb_substr(trim($titles[$i]), 0, 250);
            }
            if ($items || $adds || $annot) {
                $sec = self::override($sec, $i, $items, $adds, $annot);
            }
            if ($annot) { // penanda untuk editor pratinjau langsung
                $sec['_si'] = $i;
                $sec['_lock'] = self::locked($form, $i, $s);
            }
            $out[] = $sec;
        }
        $customs = [];
        $extra = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($cfg['extra'][$form] ?? [])), fn ($x) => $x !== ''));
        if ($extra && in_array($form, ['harian', 'bulanan'], true)) { // format lama: "item tambahan"
            $customs[] = ['title' => 'PEMERIKSAAN TAMBAHAN (SESUAI KEBUTUHAN PELANGGAN)', 'items' => $extra];
        }
        foreach ((array) ($cfg['custom'][$form] ?? []) as $c) {
            $customs[] = $c;
        }
        $n = 0;
        foreach (array_slice($customs, 0, 15) as $c) {
            $items = array_values(array_filter(array_map(fn ($x) => mb_substr(trim((string) $x), 0, 200), (array) ($c['items'] ?? [])), fn ($x) => $x !== ''));
            $title = mb_substr(trim((string) ($c['title'] ?? '')), 0, 250);
            if ($title === '' || ! $items) {
                continue;
            }
            $n++;
            if (in_array($form, ['harian', 'bulanan'], true)) {
                $rows = [];
                foreach (array_slice($items, 0, 40) as $i => $label) {
                    $rows[] = ['k' => (string) ($i + 1), 'l' => $label] + ($annot ? ['_p' => 'cs_'.($n - 1).'_'.$i] : []);
                }
                $blk = ['type' => 'table', 'k' => 'cx'.$n, 'lh' => 'Item Pemeriksaan', 'cols' => [
                    self::c('status', 'Status', 'radio', ['OK', 'NOK', 'N/A'], ['w' => 16]),
                    self::c('ket', 'Keterangan / Hasil', 'text', [], ['w' => 36]),
                ], 'rows' => $rows];
            } else {
                $its = [];
                foreach (array_slice($items, 0, 30) as $i => $label) {
                    $its[] = ['k' => 'cx'.$n.'_'.($i + 1), 'l' => $label, 'hint' => 'Unggah foto', 'f' => [self::f('ket', 'Keterangan', 'text')]] + ($annot ? ['_p' => 'cs_'.($n - 1).'_'.$i] : []);
                }
                $blk = ['type' => 'photos', 'cols' => 2, 'items' => $its];
            }
            $cs = self::sec(mb_strtoupper($title), [$blk]);
            if ($annot) {
                $cs['_cs'] = $n - 1;
            }
            array_splice($out, max(0, count($out) - 1), 0, [$cs]); // sebelum bagian pengesahan
        }

        return $out;
    }

    /** Terapkan ubah-nama / sembunyikan item (baris tabel tetap, item checklist, slot foto) dari template. */
    private static function override(array $sec, int $si, array $items, array $adds = [], bool $annot = false): array
    {
        $blocks = [];
        $addDone = false;
        foreach ($sec['blocks'] as $bi => $b) {
            $t = $b['type'] ?? '';
            if ($t === 'table' && ! isset($b['dyn'])) {
                $rows = [];
                foreach ($b['rows'] as $r) {
                    $ov = $items["s{$si}_b{$bi}_row_".$r['k']] ?? null;
                    if ($ov && ! empty($ov['x'])) {
                        continue;
                    }
                    if ($annot) {
                        $r['_p'] = "s{$si}_b{$bi}_row_".$r['k'];
                    }
                    if ($ov && isset($ov['l']) && trim($ov['l']) !== '' && ($r['l'] ?? '') !== '') {
                        $r['l'] = mb_substr(trim($ov['l']), 0, 250);
                    }
                    $rows[] = $r;
                }
                if (! $addDone && ($add = $adds["s{$si}_b{$bi}"] ?? null)) {
                    $addDone = true;
                    foreach ($add as $n => $a) {
                        $rows[] = ['k' => 'x'.($n + 1), 'l' => $a['l']] + ($annot ? ['_p' => "s{$si}_b{$bi}_add_{$n}"] : []);
                    }
                }
                if (! $rows) {
                    continue;
                }
                $b['rows'] = $rows;
            } elseif ($t === 'checklist') {
                $groups = [];
                foreach ($b['groups'] as $g) {
                    $its = [];
                    foreach ($g['items'] as $it) {
                        $ov = $items["s{$si}_b{$bi}_ck_".$it['k']] ?? null;
                        if ($ov && ! empty($ov['x'])) {
                            continue;
                        }
                        if ($annot) {
                            $it['_p'] = "s{$si}_b{$bi}_ck_".$it['k'];
                        }
                        if ($ov && isset($ov['l']) && trim($ov['l']) !== '') {
                            $it['i'] = mb_substr(trim($ov['l']), 0, 250);
                        }
                        if ($ov && isset($ov['d']) && trim($ov['d']) !== '') {
                            $it['c'] = mb_substr(trim($ov['d']), 0, 500);
                        }
                        $its[] = $it;
                    }
                    if ($its) {
                        $groups[] = ['items' => $its] + $g;
                    }
                }
                if (! $addDone && ($add = $adds["s{$si}_b{$bi}"] ?? null) && $groups) {
                    $addDone = true;
                    $max = 0;
                    foreach ($groups as $g) {
                        foreach ($g['items'] as $it) {
                            $max = max($max, (int) $it['k']);
                        }
                    }
                    $li = count($groups) - 1;
                    foreach ($add as $n => $a) {
                        $groups[$li]['items'][] = ['k' => (string) ($max + $n + 1), 'i' => $a['l'], 'c' => $a['d'] ?? ''] + ($annot ? ['_p' => "s{$si}_b{$bi}_add_{$n}"] : []);
                    }
                }
                if (! $groups) {
                    continue;
                }
                $b['groups'] = $groups;
            } elseif ($t === 'photos' && ! empty($b['items'])) {
                $its = [];
                foreach ($b['items'] as $it) {
                    $ov = $items["s{$si}_b{$bi}_ph_".$it['k']] ?? null;
                    if ($ov && ! empty($ov['x'])) {
                        continue;
                    }
                    if ($annot) {
                        $it['_p'] = "s{$si}_b{$bi}_ph_".$it['k'];
                    }
                    if ($ov && isset($ov['l']) && trim($ov['l']) !== '') {
                        $it['l'] = mb_substr(trim($ov['l']), 0, 250);
                    }
                    if ($ov && isset($ov['d']) && trim($ov['d']) !== '') {
                        $it['hint'] = mb_substr(trim($ov['d']), 0, 500);
                    }
                    $its[] = $it;
                }
                if (! $addDone && ($add = $adds["s{$si}_b{$bi}"] ?? null)) {
                    $addDone = true;
                    foreach ($add as $n => $a) {
                        $its[] = ['k' => "xs{$si}b{$bi}n".($n + 1), 'l' => $a['l'], 'hint' => $a['d'] ?? '', 'f' => []] + ($annot ? ['_p' => "s{$si}_b{$bi}_add_{$n}"] : []);
                    }
                }
                if (! $its && empty($b['dyn'])) {
                    continue;
                }
                $b['items'] = $its;
            }
            $blocks[] = $b;
        }
        $sec['blocks'] = $blocks;

        return $sec;
    }

    /**
     * Item yang dapat diedit di editor template: [indeks bagian => ['title', 'items' => [path => ['l','d','g']]]].
     * l = nama item, d = kriteria/petunjuk (boleh kosong), g = nama kelompok.
     */
    public static function editable(string $form): array
    {
        $out = [];
        foreach (self::schema($form) as $si => $sec) {
            $list = [];
            $addable = null;
            foreach ($sec['blocks'] as $bi => $b) {
                $t = $b['type'] ?? '';
                if (! $addable && (($t === 'table' && ! isset($b['dyn'])) || $t === 'checklist' || ($t === 'photos' && ! empty($b['items'])))) {
                    $addable = ['p' => "s{$si}_b{$bi}", 'kind' => $t === 'table' ? 'row' : ($t === 'checklist' ? 'ck' : 'ph')];
                }
                if ($t === 'table' && ! isset($b['dyn'])) {
                    foreach ($b['rows'] as $r) {
                        if (($r['l'] ?? '') !== '') {
                            $list["s{$si}_b{$bi}_row_".$r['k']] = ['l' => $r['l'], 'd' => null, 'g' => ''];
                        }
                    }
                } elseif ($t === 'checklist') {
                    foreach ($b['groups'] as $g) {
                        foreach ($g['items'] as $it) {
                            $list["s{$si}_b{$bi}_ck_".$it['k']] = ['l' => $it['i'], 'd' => $it['c'] ?? '', 'g' => $g['t'] ?? ''];
                        }
                    }
                } elseif ($t === 'photos') {
                    foreach ($b['items'] ?? [] as $it) {
                        $list["s{$si}_b{$bi}_ph_".$it['k']] = ['l' => $it['l'], 'd' => $it['hint'] ?? '', 'g' => ''];
                    }
                }
            }
            $out[$si] = ['title' => $sec['title'], 'items' => $list, 'addable' => $addable];
        }

        return $out;
    }

    /** Bagian yang tidak boleh disembunyikan: pengantar, identitas (formulir utama), dan pengesahan (ada tanda tangan). */
    public static function locked(string $form, int $i, array $schema): bool
    {
        $sec = $schema[$i] ?? null;
        if (! $sec || $sec['title'] === '') {
            return true;
        }
        foreach ($sec['blocks'] as $b) {
            if (($b['type'] ?? '') === 'sign') {
                return true;
            }
        }
        if (in_array($form, ['harian', 'bulanan'], true)) {
            foreach ($schema as $j => $x) {
                if ($x['title'] !== '') {
                    return $j === $i; // bagian bertajuk pertama = identitas
                }
            }
        }

        return false;
    }

    /** Daftar bagian untuk editor template: [indeks => ['title','locked']]. */
    public static function sections(string $form): array
    {
        $s = self::schema($form);
        $out = [];
        foreach ($s as $i => $sec) {
            if ($sec['title'] === '') {
                continue;
            }
            $out[$i] = ['title' => $sec['title'], 'locked' => self::locked($form, $i, $s)];
        }

        return $out;
    }

    private static function harian(): array
    {
        $oknana = ['OK', 'NOK', 'N/A'];
        $dev = [
            ['k' => 'router', 'l' => 'Router (Gateway Utama)'],
            ['k' => 'switch', 'l' => 'Switch Distribusi / Akses'],
            ['k' => 'ap', 'l' => 'Access Point (Wi-Fi)'],
            ['k' => 'ups', 'l' => 'UPS & SNMP Card', 'ov' => ['status' => ['o' => ['Normal', 'Alarm/Off']], 'mode' => ['t' => 'radio', 'o' => ['On-PLN', 'On-Bat']], 'reboot' => ['o' => ['Tidak', 'Ya']]]],
            ['k' => 'pupr', 'l' => 'Link Wallmount PUPR (CCTV)', 'ov' => ['mode' => ['t' => 'none']]],
            ['k' => 'fo', 'l' => 'Perangkat FO / MC* (Opsional)', 'ov' => ['status' => ['o' => ['UP', 'Down', 'N/A']], 'mode' => ['t' => 'none'], 'reboot' => ['o' => ['Tidak', 'N/A']]]],
        ];

        return [
            self::sec('', [self::note('Tujuan Pemeriksaan: Deteksi dini potensi gangguan layanan internet, perangkat down, anomali traffic link Primary/Secondary, kendala akses situs penting, maupun kelistrikan. Catat seluruh temuan berstatus NOK / Down / Gagal pada Bagian 7 dan segera eskalasikan ke tim NOC / Helpdesk.', 'info')]),
            self::sec('BAGIAN 1: IDENTITAS SITE, WAKTU PEMERIKSAAN & PETUGAS', [
                ['type' => 'fields', 'cols' => 2, 'items' => [
                    self::f('nama_sekolah', 'Nama Sekolah Rakyat', 'text', [], ['pf' => 'location']),
                    self::f('engineer', 'Nama Engineer On Site', 'text', [], ['pf' => 'engineer']),
                    self::f('tanggal', 'Hari / Tanggal', 'date', [], ['pf' => 'date']),
                    self::f('jam_cek', 'Jam Cek / Shift'),
                    self::f('pic_nama', 'Nama PIC Sekolah'),
                    self::f('plN', 'Listrik PLN', 'radio', ['Normal', 'Fluktuatif', 'Padam']),
                    self::f('pic_jabatan', 'Jabatan PIC Sekolah'),
                    self::f('no_wo', 'No. WO / Tiket PM'),
                ]],
            ]),
            self::sec('BAGIAN 2: MONITORING STATUS PERANGKAT (CEK ADA / TIDAKNYA PERANGKAT DOWN)', [
                ['type' => 'inline', 'items' => [self::f('sumber', 'Sumber pengecekan', 'radio', ['Dashboard NMS / Monitoring NOC', 'Pengecekan langsung di perangkat (On Site)', 'Keduanya'])]],
                ['type' => 'table', 'k' => 'dev', 'lh' => 'Kategori Perangkat (SOW)', 'cols' => [
                    self::c('qty', 'Qty UP / Total', 'pair', [], ['w' => 11]),
                    self::c('status', 'Status Operasional', 'radio', ['All UP', 'Down'], ['w' => 17]),
                    self::c('mode', 'Uptime / Mode', 'text', [], ['u' => 'jam', 'w' => 12]),
                    self::c('reboot', 'Reboot 24 Jam?', 'radio', ['Tidak', 'Ya'], ['w' => 12]),
                    self::c('ket', 'Detail Perangkat Down / Keterangan', 'text', [], ['w' => 24]),
                ], 'rows' => $dev],
                ['type' => 'inline', 'items' => [
                    self::f('alert', 'Ringkasan Alert Monitoring — adakah notifikasi alarm/down pada dashboard NMS / grup NOC dalam 24 jam terakhir?', 'radio', ['Tidak Ada', 'Ada']),
                    self::f('alert_n', 'Jumlah event', 'number', [], ['u' => 'event']),
                ]],
            ]),
            self::sec('BAGIAN 3: MONITORING TRAFFIC BERJALAN — LINK PRIMARY & SECONDARY', [
                self::note('Catat trafik aktual (live traffic) saat jam pengamatan (07:00–16:00) dari grafik Router / NMS. Apabila traffic utama beralih ke Link Secondary di luar jadwal, segera koordinasi ke NOC.', 'plain'),
                ['type' => 'table', 'k' => 'trf', 'lh' => 'Jenis Link', 'nonum' => true, 'cols' => [
                    self::c('iface', 'Device / Interface', 'text', [], ['w' => 12]),
                    self::c('status', 'Status Link', 'radio', ['UP', 'Down', 'Degraded'], ['w' => 10, 'stack' => true]),
                    self::c('rx', 'RX', 'number', [], ['u' => 'Mbps', 'w' => 9]),
                    self::c('tx', 'TX', 'number', [], ['u' => 'Mbps', 'w' => 9]),
                    self::c('util', 'Utilisasi', 'number', [], ['u' => '%', 'w' => 8]),
                    self::c('dl', 'Speedtest D', 'number', [], ['u' => 'M', 'w' => 8]),
                    self::c('ul', 'Speedtest U', 'number', [], ['u' => 'M', 'w' => 8]),
                    self::c('ping', 'Ping', 'number', [], ['u' => 'ms', 'w' => 8]),
                    self::c('loss', 'Loss', 'number', [], ['u' => '%', 'w' => 8]),
                ], 'rows' => [['k' => 'pri', 'l' => 'Link PRIMARY'], ['k' => 'sec', 'l' => 'Link SECONDARY']]],
                ['type' => 'inline', 'items' => [self::f('routing', 'Status Jalur Routing Saat Cek', 'radio', ['Normal (Via Primary)', 'Load Balance Aktif', 'Failover ke Secondary (Wajib Cek Primary!)'])]],
            ]),
            self::sec('BAGIAN 4: PENGETESAN AKSES KE SITUS / APLIKASI TERTENTU', [
                self::note('Pastikan akses diuji dari jaringan siswa/guru.', 'plain'),
                ['type' => 'table', 'k' => 'situs', 'lh' => 'Nama Situs / URL Tujuan', 'cols' => [
                    self::c('metode', 'Metode Uji', 'checks', ['Browser', 'Ping'], ['w' => 14]),
                    self::c('waktu', 'Waktu Muat', 'number', [], ['u' => 's', 'w' => 9]),
                    self::c('ping', 'Ping', 'number', [], ['u' => 'ms', 'w' => 9]),
                    self::c('status', 'Status Akses', 'radio', ['OK', 'Lambat', 'Gagal'], ['w' => 17]),
                    self::c('ket', 'Keterangan', 'text', [], ['w' => 20]),
                ], 'rows' => array_map(fn ($u, $i) => ['k' => 's'.($i + 1), 'l' => $u], self::situs(), array_keys(self::situs()))],
                self::note('Tips Uji Cepat: Jika situs gagal diakses namun Ping ke IP gateway/DNS normal, catat error yang muncul (DNS timeout / SSL error / HTTP 5xx / blokir firewall) agar tim NOC dapat mempercepat analisa.', 'info'),
            ]),
            self::sec('BAGIAN 5: CHECKLIST PEMERIKSAAN FISIK & OPERASIONAL HARIAN', [
                self::note('Keterangan Status: OK = Normal / Sesuai Standar | NOK = Ada Kendala / Perlu Tindakan (catat pada Bagian 7) | N/A = Tidak Terpasang / Opsional di Site', 'plain'),
                ['type' => 'checklist', 'k' => 'cl', 'groups' => self::harianChecklist()],
                self::note('*Poin Fiber Optic (No. 13) bersifat opsional — beri tanda N/A apabila site tidak menggunakan perangkat FO / Media Converter.', 'plain'),
            ], true),
            self::sec('BAGIAN 6: UPS & KELISTRIKAN', [
                self::note('Akses UPS melalui remote. Jika salah satu UPS gagal diakses remote (SNMP/Web timeout), berstatus On-Battery di luar pemadaman PLN, suhu di atas batas normal perangkat, atau muncul alarm baterai/fault, segera lakukan verifikasi fisik dan lampirkan bukti pada Bagian 7.', 'plain'),
                ['type' => 'table', 'k' => 'ups', 'lh' => 'Unit', 'rows' => array_map(fn ($i) => ['k' => 'u'.$i, 'l' => 'UPS '.$i], range(1, 5)), 'cols' => [
                    self::c('host', 'IP / Hostname', 'text', [], ['w' => 12]),
                    self::c('lokasi', 'Lokasi Rack / Wallmount', 'text', [], ['w' => 12]),
                    self::c('mode', 'Mode', 'radio', ['On-Line (PLN)', 'Bypass', 'On-Bat', 'Fault'], ['w' => 12, 'stack' => true]),
                    self::c('vin', 'In', 'number', [], ['u' => 'V', 'w' => 7]),
                    self::c('vout', 'Out', 'number', [], ['u' => 'V', 'w' => 7]),
                    self::c('cap', 'Cap', 'number', [], ['u' => '%', 'w' => 6]),
                    self::c('run', 'Run', 'number', [], ['u' => 'min', 'w' => 6]),
                    self::c('load', 'Load', 'number', [], ['u' => '%', 'w' => 6]),
                    self::c('temp', 'Temp', 'number', [], ['u' => '°C', 'w' => 6]),
                    self::c('status', 'Status', 'radio', ['OK', 'NOK'], ['w' => 8, 'stack' => true]),
                ]],
            ]),
            self::sec('BAGIAN 7: LOG TEMUAN DINI, TINDAK LANJUT & ESKALASI (JIKA ADA NOK / DOWN)', [
                self::note('Catat seluruh anomali dari Bagian 2–6 (termasuk perangkat down, failover ke Secondary, situs gagal diakses, atau keluhan ringan PIC).', 'plain'),
                ['type' => 'table', 'k' => 'log', 'lh' => 'No', 'dyn' => ['n' => 6, 'max' => 20, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('item', 'Perangkat / Link / Situs', 'text', [], ['w' => 16]),
                    self::c('desk', 'Deskripsi Temuan / Anomali', 'textarea', [], ['w' => 22]),
                    self::c('tindak', 'Tindakan Sementara (On Site)', 'textarea', [], ['w' => 20]),
                    self::c('eskalasi', 'Eskalasi Ke', 'radio', ['NOC', 'Helpdesk', 'CM / Tim SD'], ['w' => 12, 'stack' => true]),
                    self::c('tiket', 'No. Tiket', 'text', [], ['w' => 10]),
                    self::c('status', 'Status', 'radio', ['Open', 'Monitor', 'Closed'], ['w' => 9, 'stack' => true]),
                ]],
            ], true),
            self::sec('BAGIAN 7 (LANJUTAN): LOG LISTRIK / GANGGUAN 24 JAM & DOKUMENTASI HARIAN', [
                self::note('7A. Catatan Kejadian Pemadaman PLN / Fluktuasi Daya / Restart Perangkat (24 Jam Terakhir)', 'sub'),
                ['type' => 'table', 'k' => 'plnlog', 'lh' => 'No', 'dyn' => ['n' => 2, 'max' => 10, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('jenis', 'Jenis Kejadian', 'checks', ['PLN Padam', 'Fluktuasi', 'Link Down', 'Lainnya'], ['w' => 16, 'stack' => true]),
                    self::c('mulai', 'Jam Mulai', 'time', [], ['w' => 9]),
                    self::c('pulih', 'Jam Pulih', 'time', [], ['w' => 9]),
                    self::c('durasi', 'Durasi', 'number', [], ['u' => 'mnt', 'w' => 8]),
                    self::c('dampak', 'Dampak pada Jaringan / UPS', 'text', [], ['w' => 25]),
                    self::c('ket', 'Keterangan', 'text', [], ['w' => 20]),
                ]],
                self::note('7B. Checklist Bukti Dokumentasi Harian (Diunggah ke Portal / Folder Pelaporan)', 'sub'),
                ['type' => 'fields', 'cols' => 1, 'items' => [
                    self::f('bukti', 'Bukti yang disiapkan', 'checks', [
                        'Screenshot status perangkat UP/Down (NMS / Controller)', 'Screenshot grafik traffic Link Primary & Secondary',
                        'Screenshot hasil Speedtest & uji akses', 'Foto panel / layar status UPS',
                        'Foto kondisi Rack Wallmount & indikator LED perangkat', 'Foto temuan kerusakan / anomali (wajib jika ada NOK)',
                    ], ['cols2' => true]),
                    self::f('tautan', 'Tautan / Referensi Upload Laporan Harian'),
                    self::f('catatan', 'Catatan Tambahan / Agenda Khusus dari PIC Sekolah (mis. jadwal ujian, rapat daring, rencana pemadaman PLN, kebutuhan perapihan)', 'textarea'),
                ]],
                self::note('Panduan Eskalasi Cepat EOS: • Prioritas Tinggi (Router/Switch Down, Failover ke Secondary, UPS Alarm/Off, Situs Kritis Gagal Total): laporkan segera ke NOC & Helpdesk (< 15 menit), buat tiket gangguan, dan informasikan status ke PIC Sekolah. • Prioritas Sedang (1 AP Offline, Packet Loss/Utilisasi > 85%, Situs Lambat, Kabel/Wallplate Rusak): buat tiket CM/monitoring, lakukan penanganan sementara di lokasi bila aman, dan sertakan bukti foto/screenshot. • Batas Pelaporan: rekap formulir beserta bukti dokumentasi diunggah ke sistem pelaporan harian PT Comtronics Systems sebelum akhir jam kerja.', 'info'),
                ['type' => 'inline', 'items' => [self::f('kesimpulan', 'KESIMPULAN STATUS LAYANAN HARI INI', 'radio', ['NORMAL (ALL OK)', 'WARNING (DALAM PEMANTAUAN)', 'GANGGUAN / ESKALASI'], ['req' => true])], 'strong' => true],
            ]),
            self::sec('BAGIAN 8: PENGESAHAN PEMERIKSAAN HARIAN', [
                self::sign('sig', [
                    ['t' => 'Dilaksanakan Oleh,', 'r' => 'Engineer On Site (EOS)', 's' => '(Tanda Tangan & Nama Jelas)'],
                    ['t' => 'Diketahui Oleh,*', 'r' => 'PIC Sekolah Rakyat', 's' => '(Tanda Tangan / Paraf PIC)'],
                    ['t' => 'Diverifikasi Oleh,', 'r' => 'Supervisor / Coord. Service Delivery', 's' => '(Verifikasi Internal Berkala)'],
                ], true),
                self::note('*Paraf PIC Sekolah bersifat opsional untuk pemeriksaan rutin harian apabila PIC sedang berhalangan, namun wajib saat terdapat temuan gangguan atau tindak lanjut.', 'plain'),
            ]),
        ];
    }

    public static function situs(): array
    {
        return ['siakad.kemensos.go.id', 'sso.kemensos.go.id', 'sekat-api.kemensos.go.id', 'elsetara.kemensos.go.id', 'msrd.kemensos.go.id', 'msrmp.kemensos.go.id', 'msrma.kemensos.go.id'];
    }

    private static function harianChecklist(): array
    {
        $g = fn ($t, $items) => ['t' => $t, 'items' => array_map(fn ($i) => ['k' => (string) $i[0], 'i' => $i[1], 'c' => $i[2], 'na' => $i[3] ?? true], $items)];

        return [
            $g('A. Rack Wallmount & Kelistrikan Pendukung (3 Unit Wallmount)', [
                [1, 'Posisi & fisik Rack Wallmount', 'Terpasang kokoh di dinding, pintu terkunci, tidak bergeser/basah'],
                [2, 'Fan / Kipas Rack & sirkulasi udara', 'Kipas berputar normal, tidak bising/macet, suhu rack tidak panas'],
                [3, 'PDU, kabel power, terminal & steker', 'Terpasang rapat, tidak panas, tidak longgar/tercium bau hangus'],
                [4, 'Status indikator UPS & SNMP Card', 'Mode Online/Normal, tidak ada alarm/beep; catat % baterai/beban'],
            ]),
            $g('B. Perangkat Aktif Jaringan (Router, Switch & Interkoneksi)', [
                [5, 'Router — fisik & LED indikator', 'LED PWR/SYS/Port normal, ventilasi lancar, tidak overheat'],
                [6, 'Switch — fisik & LED indikator', 'LED daya & port aktif normal, tidak ada indikasi port flapping'],
                [7, 'Koneksi UTP Switch ke SNMP Card UPS (3 unit)', 'LED link aktif, status pemantauan daya UPS terbaca normal'],
                [8, 'Koneksi UTP ke Wallmount PUPR (Switch CCTV)', 'LED link port aktif & stabil, tidak terputus'],
            ]),
            $g('C. Jaringan Nirkabel (Access Point) & Kualitas Layanan', [
                [9, 'Fisik & LED Access Point (N unit)', 'Menyala normal, posisi tetap horizontal di atap/tengah ruangan'],
                [10, 'Uji koneksi SSID Wi-Fi (area sampling)', 'SSID terpancar, autentikasi normal, tidak ada keluhan blank spot'],
                [11, 'Uji performa internet (sesuai Bagian 3)', 'Kecepatan, latensi & packet loss masih dalam batas wajar layanan'],
            ]),
            $g('D. Pengkabelan, Wallplate & Fiber Optic (FO Opsional)', [
                [12, 'Visual kabel UTP, ducting & Wallplate Outbow', 'Tertutup pipa fleksibel/ducting, label terbaca, tidak terjepit/lepas'],
                [13, 'Fiber Optic: OTB/Roset, SFP/Patchcord LC, MC*', 'LED FX/LOS normal (tidak merah/mati), kabel tidak tertekuk (*jika ada)'],
            ]),
            $g('E. Koordinasi Proaktif & Keamanan Lingkungan', [
                [14, 'Konfirmasi proaktif ke PIC / staf sekolah', 'Tanyakan kendala ringan atau agenda penting (ujian/rapat daring)'],
                [15, 'Kerapihan & keselamatan area kerja', 'Area bersih, tidak ada kabel menjuntai bahaya, rack kembali terkunci'],
            ]),
        ];
    }

    // ---------------------------------------------------------------- dokumentasi harian
    private static function ph(string $k, string $l, string $hint, array $x = []): array
    {
        return ['k' => $k, 'l' => $l, 'hint' => $hint] + $x;
    }

    private static function dokHarian(): array
    {
        $oknok = ['OK', 'NOK'];
        $siteItems = [];
        foreach (array_merge(self::situs(), ['setara.kemensos.go.id']) as $i => $u) {
            $siteItems[] = self::ph('dok3b_'.($i + 1), 'Situs '.($i + 1).': '.$u, 'Pastikan URL/host, status muat/reply & jam terlihat jelas.', ['req' => true]);
        }
        $ups = [];
        foreach ([1, 2, 3] as $i) {
            $ups[] = self::ph('dok4_'.$i, '4'.chr(64 + $i).'. UPS Unit '.$i.' — Dashboard Remote', 'Tampilkan: Status Listrik (In/Out V, Hz, Mode), Baterai (%, Health, Runtime), Load (%), Temperature (°C), Alarm & Timestamp.', [
                'req' => true, 'f' => [self::f('host', 'IP / Hostname'), self::f('rack', 'Lokasi Rack')],
            ]);
        }
        $racks = [];
        foreach ([1, 2, 3] as $i) {
            $racks[] = self::ph('dok5_'.$i, '5'.chr(64 + $i).'. Rack Wallmount '.$i.' (Terbuka)', 'Vertikal (3:4), tegak lurus. Tampak perangkat, LED & kabel rapi.', [
                'req' => true, 'tall' => true, 'f' => [
                    self::f('lokasi', 'Lokasi'), self::f('jam', 'Jam Foto', 'time'),
                    self::f('led', 'Perangkat & LED', 'radio', $oknok), self::f('kabel', 'Kabel', 'radio', ['Rapi', 'Perlu Rapih']),
                ],
            ]);
        }
        $aspek = [
            'Seluruh perangkat aktif & pasif terpasang kokoh, tidak miring / kendor (Router, Switch, OTB/MC, PDU, UPS bila di dalam rack)',
            'Status indikator LED PWR / SYS / Port Link terlihat normal (tidak merah / fault / mati / flapping)',
            'Kabel UTP / patchcord / FO / power tersusun rapi, terikat dengan velcro/cable ties, tidak kusut atau tertekuk tajam',
            'Label port / kabel masih terbaca dan konektor RJ45 / SFP / power terpasang rapat',
            'Kipas / ventilasi rack berfungsi baik, suhu ruang/rack terasa normal (tidak overheat / berdebu tebal)',
            'Tidak ada rembesan air, sarang serangga/tikus, bau hangus, atau benda asing di dalam maupun atas rack',
            'Setelah pemeriksaan & pemotretan selesai, pintu rack ditutup dan dikunci kembali dengan aman',
        ];
        $temuan = [];
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $temuan[] = self::ph('dok6_'.$i, 'Temuan #'.$i, 'Dapat berupa foto fisik rack/LED atau screenshot error NMS/UPS/situs.', ['hideif' => $i > 4, 'f' => [
                self::f('tiket', 'No. Tiket'), self::f('sumber', 'Perangkat / Sumber'), self::f('uraian', 'Uraian Anomali'),
                self::f('tindak', 'Tindakan', 'checks', ['NOC', 'CM']), self::f('status', 'Status', 'radio', ['Open', 'Mon.', 'Closed']),
            ]]);
        }

        return [
            self::sec('', [
                self::note('Petunjuk Pengisian (Rev. 02 — Mode Remote + Fisik Rack): Unggah screenshot / foto asli pada kotak foto dengan timestamp & angka terbaca jelas. Tidak perlu foto per perangkat terpisah — status perangkat dipantau remote lewat ICMP NMS (DOK 1) & status UPS lewat monitoring remote (DOK 4), sedangkan foto fisik harian cukup 3 Rack Wallmount pintu terbuka (DOK 5). Status NOK / Anomali wajib didokumentasikan pada DOK 6.', 'info'),
                ['type' => 'fields', 'cols' => 1, 'items' => [
                    self::f('nama_sekolah', 'Nama Sekolah Rakyat', 'text', [], ['pf' => 'location']),
                    self::f('tanggal', 'Hari / Tanggal', 'date', [], ['pf' => 'date']),
                    self::f('no_wo', 'No. WO / Tiket PM'),
                ]],
                ['type' => 'summary', 'title' => 'RINGKASAN KELENGKAPAN DOKUMENTASI HARIAN — 6 POIN UTAMA', 'items' => [
                    ['DOK 1 [Remote] — Screenshot NMS status ICMP keseluruhan', ['dok1']],
                    ['DOK 2 [Remote] — Screenshot grafik traffic Link Primary & Secondary', ['dok2a']],
                    ['DOK 3 [Remote] — Screenshot Speedtest & uji akses situs kritis', ['dok3a_pri']],
                    ['DOK 4 [Remote] — Screenshot status UPS remote (3 unit: bat., listrik, suhu)', ['dok4_1', 'dok4_2', 'dok4_3']],
                    ['DOK 5 [Fisik] — Foto 3 Rack Wallmount pintu terbuka (LED & kabel)', ['dok5_1', 'dok5_2', 'dok5_3']],
                    ['DOK 6 [Kond.] — Foto / screenshot temuan anomali', ['dok6_1'], 'optional' => true],
                ]],
            ]),
            self::sec('BAGIAN A [REMOTE] • SCREENSHOT MONITORING NMS & TRAFFIC', [
                self::note('DOK 1 | Screenshot Monitoring NMS — Status ICMP Perangkat Keseluruhan  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 1, 'items' => [self::ph('dok1', '1A. Dashboard NMS Status ICMP Keseluruhan (tanpa foto per perangkat — Router, Switch, AP, UPS/SNMP & Link PUPR) • Rasio 16:9', 'Pastikan daftar/rekap host UP & Down, latency/packet loss ICMP, nama site, serta tanggal/jam capture terbaca jelas.', ['req' => true])]],
                ['type' => 'inline', 'items' => [
                    self::f('d1_sumber', 'Sumber', 'radio', ['NMS NOC (ICMP)', 'Controller AP', 'Keduanya']),
                    self::f('d1_jam', 'Jam Capture', 'time'), self::f('d1_total', 'Total Monitor', 'number', [], ['u' => 'host']),
                ]],
                ['type' => 'inline', 'items' => [
                    self::f('d1_up', 'UP', 'number', [], ['u' => 'unit']), self::f('d1_down', 'Down', 'number', [], ['u' => 'unit']),
                    self::f('d1_hl', 'High Latency / Loss', 'number', [], ['u' => 'unit']),
                    self::f('d1_status', 'Status', 'radio', ['All UP', 'Ada Down/Deg.']),
                ]],
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('d1_cat', 'Catatan (sebutkan host bila Down / Restart 24 jam terakhir)')]],
                self::note('DOK 2 | Screenshot Grafik Traffic Link Primary & Secondary  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => [
                    self::ph('dok2a', '2A. Grafik Traffic Link PRIMARY (Utama)', 'Perlihatkan sumbu waktu, skala Mbps (RX/TX) & jam capture.', ['req' => true]),
                    self::ph('dok2b', '2B. Grafik Traffic Link SECONDARY (Backup / Cadangan)', "Jika 1 grafik gabungan dengan Primary, unggah di 2A & tulis 'Gabung 2A'."),
                ]],
            ]),
            self::sec('BAGIAN B [REMOTE] • SCREENSHOT SPEEDTEST & UJI AKSES SITUS / APLIKASI', [
                self::note('DOK 3A | Screenshot Hasil Speedtest (Link Primary & Secondary)  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => [
                    self::ph('dok3a_pri', 'Speedtest — Link PRIMARY', 'Perlihatkan Download, Upload, Ping, Jitter & server uji.', ['req' => true]),
                    self::ph('dok3a_sec', 'Speedtest — Link SECONDARY (opsional jika standby)', 'Tandai N/A jika tidak dijadwalkan uji speedtest harian.'),
                ]],
                self::note('DOK 3B | Screenshot Uji Akses Situs / Aplikasi  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'small' => true, 'items' => $siteItems],
            ], true),
            self::sec('BAGIAN C [REMOTE] • SCREENSHOT MONITORING STATUS UPS BY REMOTE (3 UNIT)', [
                self::note('Panduan Capture UPS Remote: pengganti foto fisik panel UPS — lampirkan tangkapan layar dashboard monitoring remote (Web UI / SNMP / NMS UPS) untuk masing-masing unit. Pastikan terlihat jelas: status listrik (input/output V & Hz, mode PLN/Battery/Bypass), % baterai & estimasi runtime, beban (%), temperature (°C), status alarm, serta jam capture.', 'info'),
                self::note('DOK 4 | Screenshot Status UPS by Remote (Baterai, Listrik, Beban, Temperature & Alarm)  (REMOTE • WAJIB 3 UNIT)', 'sub'),
                ['type' => 'photos', 'cols' => 1, 'items' => $ups],
            ], true),
            self::sec('BAGIAN D [FISIK] • FOTO KONDISI RACK WALLMOUNT — PINTU RACK TERBUKA (3 UNIT)', [
                self::note('Standar Foto Rack Terbuka (pengganti foto per perangkat): cukup 1 foto jelas per Rack Wallmount dalam kondisi pintu terbuka lebar — tidak perlu foto close-up per perangkat. Setiap foto wajib memperlihatkan sekaligus: (1) seluruh perangkat terpasang, (2) indikator LED perangkat menyala terbaca, dan (3) penataan kabel/patchcord yang rapi. Gunakan pencahayaan cukup tanpa pantulan flash berlebih, lalu kunci kembali pintu rack setelah selesai dokumentasi.', 'info'),
                self::note('DOK 5 | Foto Kondisi Rack Wallmount — Pintu Terbuka (Perangkat, LED & Kabel Rapi)  (FISIK • WAJIB 3 RACK)', 'sub'),
                ['type' => 'photos', 'cols' => 3, 'items' => $racks],
                self::note('CHECKLIST VERIFIKASI VISUAL PER RACK WALLMOUNT (diisi bersamaan saat pengambilan foto)', 'sub'),
                ['type' => 'table', 'k' => 'vis', 'lh' => 'Aspek Pemeriksaan Visual di Dalam Rack', 'cols' => [
                    self::c('r1', 'Rack 1', 'radio', $oknok, ['w' => 13]), self::c('r2', 'Rack 2', 'radio', $oknok, ['w' => 13]), self::c('r3', 'Rack 3', 'radio', $oknok, ['w' => 13]),
                ], 'rows' => array_map(fn ($a, $i) => ['k' => 'a'.($i + 1), 'l' => $a], $aspek, array_keys($aspek))],
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('rack_cat', 'Catatan kondisi fisik rack / perapihan kabel / tindak lanjut sementara', 'textarea')]],
                self::note('*Catatan: Jika ditemukan LED merah/mati, kabel longgar/rusak, kipas mati, atau perangkat bermasalah di dalam salah satu Rack Wallmount, wajib sertakan foto close-up temuan tersebut pada DOK 6.', 'plain'),
            ], true),
            self::sec('BAGIAN E [KONDISIONAL] • TEMUAN KERUSAKAN / ANOMALI (WAJIB JIKA ADA NOK) & PENGESAHAN', [
                ['type' => 'inline', 'items' => [self::f('temuan_status', 'Status Temuan Hari Ini', 'radio', ['NIHIL TEMUAN (seluruh item remote & rack normal — DOK 6 kosong)', 'ADA NOK / ANOMALI (wajib lampirkan bukti)'])]],
                self::note('DOK 6 | Lampiran Foto Fisik / Screenshot Anomali, Kerusakan atau Error Remote  (WAJIB JIKA NOK)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => $temuan],
                self::note('Jika terdapat lebih dari 4 temuan NOK/anomali pada hari yang sama, gunakan slot Temuan #5 dan #6. Seluruh temuan wajib tercatat pula pada Log Temuan Dini di FORM-PM-DAILY-SR-01 (Bagian 7).', 'plain'),
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('tautan', 'Tautan Folder / Portal Pelaporan')]],
                self::sign('sig', [
                    ['t' => 'Disusun & Diunggah Oleh,', 'r' => 'Engineer On Site (EOS)', 's' => '(Tanda Tangan & Nama Jelas)'],
                    ['t' => 'Diketahui Oleh,*', 'r' => 'PIC Sekolah Rakyat', 's' => '(Paraf / Tanda Tangan PIC)'],
                    ['t' => 'Diverifikasi Oleh,', 'r' => 'Supervisor / Coord. Service Delivery', 's' => '(Verifikasi Internal Berkala)'],
                ], true),
                self::note('*Paraf PIC Sekolah bersifat opsional untuk dokumentasi rutin tanpa temuan, namun wajib disertakan saat terdapat kerusakan/gangguan atau tindak lanjut (DOK 6 terisi).', 'plain'),
            ], true),
        ];
    }

    // ---------------------------------------------------------------- bulanan
    private static function bulanan(): array
    {
        $oknana = ['OK', 'NOK', 'N/A'];
        $assets = [
            ['Rack Wallmount (dinding + PDU & Fan)', false], ['Router (Gateway Utama)', false], ['Switch (Distribusi / Akses)', false],
            ['Access Point (Wi-Fi — sesuai denah)', false], ['UPS', false], ['SNMP Card UPS', false], ['Wallplate Outbow / Outlet LAN', false],
            ['Kabel / Link ke Wallmount PUPR (CCTV)', false], ['OTB / Roset Fiber Optic* (Opsional)', true], ['Media Converter / MC* (Opsional)', true],
            ['SFP & Patchcord LC* (Opsional)', true], ['Perangkat Tambahan:', false], ['Perangkat Tambahan:', false],
        ];
        $assetRows = [];
        foreach ($assets as $i => $a) {
            $r = ['k' => 'a'.($i + 1), 'l' => $a[0]];
            if ($i >= 11) {
                $r['ltext'] = 'nama';
            }
            $assetRows[] = $r;
        }

        return [
            self::sec('', [self::note('Tujuan & Petunjuk Pelaksanaan: Dilaksanakan minimal 1× setiap bulan untuk perawatan menyeluruh, verifikasi jumlah & kondisi aset perangkat (memastikan tidak ada perangkat rusak, hilang, atau berubah tanpa catatan), pengujian per Access Point & per Outlet LAN, serta uji failover link. Aktivitas uji backup UPS, failover, reboot, atau update firmware wajib dikoordinasikan dengan PIC Sekolah & tim NOC di luar jam KBM.', 'info')]),
            self::sec('BAGIAN 1: IDENTITAS SITE, JADWAL & TIM PELAKSANA', [
                ['type' => 'fields', 'cols' => 2, 'items' => [
                    self::f('nama_sekolah', 'Nama Sekolah Rakyat', 'text', [], ['pf' => 'location']),
                    self::f('jam_cek', 'Jam Cek / Shift'),
                    self::f('periode', 'Periode Bulan / Tahun', 'text', [], ['pf' => 'period']),
                    self::f('no_wo', 'No. WO / Tiket PM'),
                    self::f('engineer', 'Nama Engineer On Site', 'text', [], ['pf' => 'engineer']),
                    self::f('wa_pic', 'No. WA PIC / Tim NOC'),
                    self::f('pic_nama', 'Nama PIC Sekolah'),
                    self::f('tgl_pelaksanaan', 'Tanggal Pelaksanaan', 'date', [], ['pf' => 'date']),
                    self::f('pic_jabatan', 'Jabatan PIC Sekolah'),
                ]],
            ]),
            self::sec('BAGIAN 2: CHECKLIST KESIAPAN K3, APD & PERALATAN KERJA (PRE-CHECK EOS)', [
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('k3', 'Kesiapan', 'checks', [
                    'APD (helm/sepatu/sarung tangan)', 'Tangga lipat kondisi aman', 'Kuas / vacuum / microfiber', 'Toolkit crimping & LAN Tester',
                    'Label printer / spidol permanen', 'Multimeter / Tang Ampere', 'Laptop uji + Speedtest / Wi-Fi', 'OPM / OTDR (opsional — jika FO)',
                ], ['cols2' => true])]],
            ]),
            self::sec('BAGIAN 3: FORM JUMLAH PERANGKAT & REKAP KONDISI ASET (DETEKSI RUSAK / HILANG / SELISIH)', [
                self::note('Hitung fisik seluruh unit terpasang & cadangan di lokasi. Pastikan Baik + Rusak = Qty Aktual, dan catat Serial Number bila terdapat perangkat rusak, hilang, atau penggantian.', 'plain'),
                ['type' => 'table', 'k' => 'ast', 'lh' => 'Jenis Perangkat / Aset (Acuan SOW)', 'cols' => [
                    self::c('sow', 'Qty SOW/Base', 'number', [], ['w' => 8]), self::c('aktual', 'Qty Aktual', 'number', [], ['w' => 8]),
                    self::c('baik', 'Baik (Unit)', 'number', [], ['w' => 7]), self::c('rusak', 'Rusak / Kendala', 'number', [], ['w' => 8]),
                    self::c('hilang', 'Hilang / Tdk Ada', 'number', [], ['w' => 8]), self::c('selisih', 'Selisih (+ / -)', 'diff', [], ['a' => 'aktual', 'b' => 'sow', 'w' => 8]),
                    self::c('sn', 'No. Seri (SN) Bermasalah / Keterangan Lokasi', 'text', [], ['w' => 20]),
                ], 'rows' => $assetRows],
                ['type' => 'inline', 'items' => [self::f('ast_hasil', 'Hasil Verifikasi Jumlah Aset', 'radio', ['LENGKAP & BAIK (nihil selisih/hilang)', 'ADA RUSAK (catat di Bagian 6)', 'ADA HILANG / SELISIH (wajib Berita Acara!)'])]],
                self::note('*Baris 9–11 (Fiber Optic) bersifat opsional — isi N/A apabila site tidak menggunakan instalasi FO / Media Converter. Kolom Qty SOW/Base diisi sesuai baseline denah / BAST instalasi site.', 'plain'),
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('ast_cat', 'Catatan perubahan lokasi perangkat / penggantian RMA / selisih aset dibanding bulan lalu', 'textarea')]],
            ]),
            self::sec('BAGIAN 4: CHECKLIST PREVENTIVE MAINTENANCE BULANAN (KATEGORI A–H)', [
                self::note('Panduan Status: OK = Normal / Sesuai Standar | NOK = Tidak Sesuai / Perlu Tindakan (catat di Bagian 6) | N/A = Opsional / Tidak Terpasang di Site', 'plain'),
                ['type' => 'checklist', 'k' => 'cl', 'notehead' => 'Tindakan Dilakukan / Keterangan', 'groups' => self::bulananChecklist()],
                self::note('*Item Kategori G (Fiber Optic) bersifat opsional — tandai N/A apabila site tidak menggunakan perangkat FO / Media Converter.', 'plain'),
            ], true),
            self::sec('BAGIAN 5: DATA HASIL PENGUKURAN TEKNIS BULANAN', [
                self::note('5A. Pengukuran Daya, Kelistrikan & UPS (3 Unit + SNMP Card)', 'sub'),
                ['type' => 'table', 'k' => 'pw', 'lh' => 'Unit', 'nonum' => true, 'rows' => [['k' => 'u1', 'l' => 'UPS 1'], ['k' => 'u2', 'l' => 'UPS 2'], ['k' => 'u3', 'l' => 'UPS 3']], 'cols' => [
                    self::c('rack', 'Lokasi Rack', 'text', [], ['w' => 14]), self::c('vin', 'V Input (AC)', 'number', [], ['u' => 'V', 'w' => 9]),
                    self::c('vout', 'V Output (AC)', 'number', [], ['u' => 'V', 'w' => 9]), self::c('load', 'Beban', 'number', [], ['u' => '%', 'w' => 8]),
                    self::c('bat', 'Baterai', 'number', [], ['u' => '%', 'w' => 8]), self::c('snmp', 'SNMP Card', 'radio', ['OK', 'NOK'], ['w' => 10, 'stack' => true]),
                    self::c('uji', 'Hasil Uji Backup / Fisik', 'radio', ['Normal', 'Perlu Cek'], ['w' => 14, 'stack' => true]),
                ]],
                self::note('5B. Pengujian Link Primary / Secondary, Uji Failover & Backup Konfigurasi', 'sub'),
                ['type' => 'table', 'k' => 'lnk', 'lh' => 'Parameter / Link', 'nonum' => true, 'rows' => [
                    ['k' => 'pri', 'l' => 'Link PRIMARY (LAN)'],
                    ['k' => 'sec', 'l' => 'Link SECONDARY (LAN)', 'ov' => ['hasil' => ['o' => ['OK', 'Gagal', 'N/A']]]],
                    ['k' => 'cfg', 'l' => 'Backup Config (NOC): Router + 4 Switch', 'ov' => ['prov' => ['t' => 'none'], 'dl' => ['t' => 'none'], 'ul' => ['t' => 'none'], 'ping' => ['t' => 'none'], 'loss' => ['t' => 'none'], 'hasil' => ['o' => ['Tersimpan', 'Perlu Update']]]],
                ], 'cols' => [
                    self::c('prov', 'Provider', 'text', [], ['w' => 11]), self::c('kap', 'Kapasitas', 'number', [], ['u' => 'M', 'w' => 7]),
                    self::c('dl', 'Download', 'number', [], ['u' => 'Mbps', 'w' => 8]), self::c('ul', 'Upload', 'number', [], ['u' => 'Mbps', 'w' => 8]),
                    self::c('ping', 'Ping', 'number', [], ['u' => 'ms', 'w' => 7]), self::c('loss', 'Loss', 'number', [], ['u' => '%', 'w' => 6]),
                    self::c('hasil', 'Hasil Uji Failover / Backup', 'radio', ['OK', 'Gagal'], ['w' => 14, 'stack' => true]),
                    self::c('failover_dtk', 'Failover', 'number', [], ['u' => 'dtk', 'w' => 7]), self::c('ket', 'Tgl / Ket.', 'text', [], ['w' => 12]),
                ]],
                self::note('5C. Pengukuran Redaman Fiber Optic (opsional — kosongkan bila site tanpa FO)', 'sub'),
                ['type' => 'table', 'k' => 'fo', 'lh' => 'No', 'dyn' => ['n' => 3, 'max' => 10, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('titik', 'Titik / Jalur Link FO', 'text', [], ['w' => 20]), self::c('perangkat', 'Perangkat (OTB / MC / SFP)', 'text', [], ['w' => 18]),
                    self::c('rx', 'Redaman RX', 'number', [], ['u' => 'dBm', 'w' => 10]), self::c('tx', 'Redaman TX', 'number', [], ['u' => 'dBm', 'w' => 10]),
                    self::c('status', 'Status / Keterangan', 'radio', ['OK', 'Degraded', 'N/A'], ['w' => 16, 'stack' => true]),
                ]],
            ], true),
            self::sec('BAGIAN 6: RINGKASAN TREN OPERASIONAL & RENCANA TINDAK LANJUT (CM)', [
                self::note('6A. Rekapitulasi Tren Bulanan (perbandingan dengan bulan sebelumnya)', 'sub'),
                ['type' => 'fields', 'cols' => 2, 'items' => [
                    self::f('tiket_lalu', 'Total Tiket Gangguan (CM) — Bulan Lalu', 'number'), self::f('tiket_ini', 'Total Tiket Gangguan (CM) — Bulan Ini', 'number'),
                    self::f('down_jam', 'Total Downtime Bulan Ini', 'number', [], ['u' => 'jam']), self::f('down_mnt', 'Total Downtime Bulan Ini', 'number', [], ['u' => 'menit']),
                    self::f('sla', 'Pencapaian SLA', 'number', [], ['u' => '%']),
                ]],
                ['type' => 'recap', 'items' => [['Hasil Uji AP (Lampiran A)', 'ap', 'status'], ['Hasil Uji Outlet (Lampiran B)', 'ol', 'status']]],
                self::note('6B. Daftar Temuan, Perangkat Rusak/Hilang, Kebutuhan Material & Rencana Tindak Lanjut (CM)', 'sub'),
                ['type' => 'table', 'k' => 'tl', 'lh' => 'No', 'dyn' => ['n' => 5, 'max' => 20, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('kat', 'Kategori', 'radio', ['Aset', 'Rack', 'AP', 'Outlet', 'UPS', 'FO'], ['w' => 10, 'stack' => true]),
                    self::c('uraian', 'Uraian Temuan / Kebutuhan Material / Aset', 'textarea', [], ['w' => 28]),
                    self::c('prio', 'Prioritas', 'radio', ['Tinggi', 'Sedang', 'Rendah'], ['w' => 9, 'stack' => true]),
                    self::c('pic', 'PIC Tindak Lanjut', 'text', [], ['w' => 12]), self::c('target', 'Target Selesai', 'date', [], ['w' => 11]),
                    self::c('status', 'Status', 'radio', ['Open', 'Proses', 'Closed'], ['w' => 9, 'stack' => true]),
                ]],
            ], true),
            self::sec('BAGIAN 7: DAFTAR LAMPIRAN DOKUMENTASI WAJIB', [
                ['type' => 'fields', 'cols' => 1, 'items' => [
                    self::f('lampiran', 'Lampiran', 'checks', [
                        'Foto Rack Wallmount 1–3 tampak depan (sebelum & sesudah)', 'Foto panel / layar indikator UPS (3 unit) & status SNMP',
                        'Foto kabel dalam rack, cable management & pelabelan', 'Foto LED indikator Router (1 unit) & Switch (4 unit)',
                        'Lampiran A terisi (Checklist Uji Per Access Point)', 'Lampiran B terisi (Checklist Uji Per Outlet LAN)',
                        'Screenshot Speedtest Primary/Secondary & uji failover', 'Foto sampling AP di plafon & Wallplate Outbow',
                        'Foto OTB/MC/SFP & hasil OPM (opsional jika ada FO)', 'Berita Acara selisih/kerusakan aset (bila ada NOK aset)',
                    ], ['cols2' => true]),
                    self::f('tautan', 'Dokumentasi maintenance diunggah pada tautan'),
                    self::f('catatan_pic', 'Catatan / Masukan / Permintaan Khusus dari PIC Sekolah Rakyat', 'textarea'),
                ]],
                ['type' => 'inline', 'strong' => true, 'items' => [self::f('kesimpulan', 'KESIMPULAN KONDISI LAYANAN BULAN INI', 'radio', ['BAIK / NORMAL', 'CUKUP (ada tindak lanjut ringan)', 'PERLU PERBAIKAN SEGERA'], ['req' => true])]],
            ]),
            self::sec('BAGIAN 8: PENGESAHAN PREVENTIVE MAINTENANCE BULANAN', [
                self::sign('sig', [
                    ['t' => 'Dilaksanakan Oleh,', 'r' => 'Engineer On Site (EOS)', 's' => '(Nama Jelas & Tanda Tangan)'],
                    ['t' => 'Diketahui & Disetujui Oleh,', 'r' => 'PIC Sekolah Rakyat', 's' => '(Nama Jelas, TTD & Stempel Sekolah)'],
                    ['t' => 'Diverifikasi Oleh,', 'r' => 'Supervisor / Coord. Service Delivery', 's' => '(PT Comtronics Systems)'],
                ]),
            ]),
            self::sec('LAMPIRAN A: CHECKLIST PENGETESAN PER ACCESS POINT', [
                self::note('Acuan normal: posisi horizontal di plafon tengah ruang, RSSI ≥ -65 dBm, LED Online. Kriteria centang: Posisi & Fisik = horizontal plafon tengah ruang & bersih | Kabel & Ducting = tertutup pipa fleksibel/ducting | LED & Online = normal di controller | SSID & Auth = terpancar & login lancar.', 'plain'),
                ['type' => 'table', 'k' => 'ap', 'lh' => 'Kode AP', 'nonum' => true, 'dyn' => ['n' => 20, 'max' => 60, 'prefix' => 'AP-', 'pad' => 2], 'cols' => [
                    self::c('ruang', 'Ruangan / Lokasi Titik Access Point', 'text', [], ['w' => 17]),
                    self::c('fisik', 'Posisi & Fisik', 'check', [], ['w' => 5]), self::c('kabel', 'Kabel & Ducting', 'check', [], ['w' => 5]),
                    self::c('led', 'LED & Online', 'check', [], ['w' => 5]), self::c('ssid', 'SSID & Auth', 'check', [], ['w' => 5]),
                    self::c('rssi', 'Sinyal RSSI', 'number', [], ['u' => 'dBm', 'w' => 8]),
                    self::c('dl', 'Down', 'number', [], ['u' => 'M', 'w' => 6]), self::c('ul', 'Up', 'number', [], ['u' => 'M', 'w' => 6]),
                    self::c('status', 'Status Akhir', 'radio', ['OK', 'NOK'], ['w' => 8, 'stack' => true]),
                    self::c('cat', 'Catatan / Temuan', 'text', [], ['w' => 14]),
                ]],
                ['type' => 'recap', 'items' => [['Rekap Uji Access Point', 'ap', 'status']], 'paraf' => true],
            ], true),
            self::sec('LAMPIRAN B: CHECKLIST PENGETESAN PER OUTLET LAN / WALLPLATE OUTBOW', [
                self::note('Memastikan tidak ada kabel drop ke 100M, pin putus, label pudar, atau outbow pecah. Kriteria centang: Label = terbaca di port & rack | Fisik = menempel kuat & RJ45 tidak pecah | LAN Tester = 8-pin Pass | DHCP/Ping = dapat IP VLAN & Ping GW OK.', 'plain'),
                ['type' => 'table', 'k' => 'ol', 'lh' => 'Kode Outlet', 'nonum' => true, 'dyn' => ['n' => 25, 'max' => 100, 'prefix' => 'OL-', 'pad' => 2], 'cols' => [
                    self::c('ruang', 'Ruangan / Lokasi Wallplate Outbow', 'text', [], ['w' => 15]), self::c('sw', 'Switch & No. Port', 'text', [], ['w' => 10]),
                    self::c('label', 'Label 2 Ujung', 'check', [], ['w' => 5]), self::c('fisik', 'Fisik Outbow', 'check', [], ['w' => 5]),
                    self::c('tester', 'LAN Tester', 'check', [], ['w' => 5]),
                    self::c('speed', 'Negotiated Link Speed', 'radio', ['1G', '100M', 'No'], ['w' => 8, 'stack' => true]),
                    self::c('dhcp', 'DHCP / Ping', 'check', [], ['w' => 5]), self::c('status', 'Status Akhir', 'radio', ['OK', 'NOK'], ['w' => 8, 'stack' => true]),
                    self::c('cat', 'Catatan / Tindak Lanjut', 'text', [], ['w' => 14]),
                ]],
                ['type' => 'recap', 'items' => [['Rekap Uji Outlet LAN', 'ol', 'status']], 'paraf' => true],
            ], true),
        ];
    }

    private static function bulananChecklist(): array
    {
        $g = fn ($t, $items) => ['t' => $t, 'items' => array_map(fn ($i) => ['k' => (string) $i[0], 'i' => $i[1], 'c' => $i[2], 'na' => true], $items)];

        return [
            $g('A. Rack Wallmount & Lingkungan Instalasi', [
                [1, 'Pemasangan dinding Rack Wallmount', 'Kokoh di dinding (baut/dynabolt kencang), tidak di lantai atau meja'],
                [2, 'Pembersihan fisik dalam/luar rack & kunci pintu', 'Bebas debu, serangga & lembap; engsel serta kunci pintu berfungsi'],
                [3, 'Pemeriksaan & pembersihan Fan / Kipas Rack', 'Putaran stabil, ventilasi tidak tersumbat, tidak bergetar/bising'],
                [4, 'Pipa fleksibel / ducting jalur kabel ke rack', 'Utuh, rapat, tertutup baik, tidak retak atau terlepas'],
                [5, 'Suhu & kondisi lingkungan ruang rack', 'Ventilasi ruangan memadai, tidak bocor/lembap; suhu ruang normal'],
            ]),
            $g('B. Kelistrikan, PDU, Terminal & UPS + SNMP Card', [
                [6, 'PDU, kabel power, terminal & steker', 'Terpasang kuat, tidak kendor, retak, gosong, atau panas berlebih'],
                [7, 'Pengukuran tegangan listrik input & output', 'Voltase PLN/UPS dalam batas aman (~210–230V AC); catat di Bagian 5A'],
                [8, 'Self-test / uji backup baterai UPS (izin PIC)', 'Baterai tidak kembung/bocor, mampu menahan beban saat uji singkat'],
                [9, 'Koneksi UTP Switch ke SNMP Card UPS', 'Terhubung aktif, status daya/alarm SNMP terbaca di monitoring'],
            ]),
            $g('C. Perangkat Router (1 Unit) & Koordinasi Tim NOC', [
                [10, 'Pembersihan fisik & cek LED indikator Router', 'Lubang ventilasi bersih, LED PWR/SYS/Port normal, tidak overheat'],
                [11, 'Cek CPU, memori, suhu & uptime (bersama NOC)', 'Utilisasi normal, tidak ada indikasi restart/crash berulang'],
                [12, 'Verifikasi backup konfigurasi & log sistem Router', 'Backup config terbaru tersimpan di NOC; catat tgl backup di Bagian 5B'],
                [13, 'Perapihan cable management & label Router', 'Kabel rapi di cable management, label tujuan terbaca jelas'],
            ]),
            $g('D. Perangkat Switch (4 Unit) & Interkoneksi Jaringan', [
                [14, 'Pembersihan fisik & ventilasi Switch (4 unit)', 'Bebas debu, tidak panas berlebih, kipas internal (jika ada) normal'],
                [15, 'Cek error counter, flapping & PoE (bersama NOC)', 'Tidak ada CRC/drop/flapping berulang, suplai daya PoE stabil'],
                [16, 'Verifikasi backup config Switch & VLAN', 'Backup config terbaru tersimpan di NOC & sesuai topologi site'],
                [17, 'Interkoneksi UTP: Router, AP, SNMP & Wallmount PUPR', 'Konektor RJ45 mengunci rapat ke Switch CCTV/PUPR & perangkat lain'],
                [18, 'Pelabelan kabel di kedua ujung sesuai tujuan', 'Seluruh label utuh & terbaca; cetak ulang bila pudar/terlepas'],
            ]),
            $g('E. Access Point & Pengujian Kualitas Wi-Fi', [
                [19, 'Pembersihan fisik & posisi Access Point', 'Bersih; posisi tetap horizontal (atap/plafon) di tengah ruangan'],
                [20, 'Jalur kabel LAN ke setiap titik Access Point', 'Tertutup pipa fleksibel/ducting, tidak ada bagian terjepit/terbuka'],
                [21, 'Uji menyeluruh per Access Point (Lampiran A)', 'Seluruh AP diuji SSID, auth, sinyal dBm & speed pada Lampiran A'],
                [22, 'Cek status controller & rekomendasi firmware (NOC)', 'Seluruh AP online; update firmware hanya di luar jam KBM + izin NOC'],
            ]),
            $g('F. Kabel Jaringan (Cat6/Cat6e), Wallplate Outbow & Perapihan', [
                [23, 'Inspeksi crimping RJ45 & kabel Cat6/Cat6e', 'Konektor tidak korosi/kendor; uji pin-out & speed per titik di Lampiran B'],
                [24, 'Uji per Outlet LAN / Wallplate Outbow (Lampiran B)', 'Menempel kuat, utuh, label sesuai, 1G/100M & DHCP/Ping OK'],
                [25, 'Perapihan ulang (re-dressing) instalasi kabel', 'Kabel dalam & luar rack terikat rapi (velcro/cable ties), tidak kusut'],
            ]),
            $g('G. Infrastruktur Fiber Optic — Opsional (diisi bila ada FO di site)', [
                [26, 'OTB / Roset Fiber Optic (N unit)*', 'Tertutup rapi, bebas debu, tidak ada tekukan tajam pada core'],
                [27, 'SFP & Patchcord LC (N unit)*', 'Terpasang rapat, bersih, tidak kendor; LED link normal'],
                [28, 'Media Converter / MC (N unit)*', 'Adaptor daya normal, ventilasi bersih, LED PWR/FX/TX normal'],
                [29, 'Pengukuran redaman sinyal optik (OPM)*', 'Nilai RX/TX dalam batas toleransi link (catat di Bagian 5C)'],
                [30, 'Jalur kabel FO & area splicing / pelurusan core*', 'Jalur aman dari jepitan/hewan, pelindung splice utuh'],
            ]),
            $g('H. Uji Failover, Commissioning, Keamanan & Dokumentasi As-Built', [
                [31, 'Uji performa Link Primary/Secondary & Failover', 'Switchover ke link cadangan sukses saat diuji (di luar jam KBM + izin PIC)'],
                [32, 'Kesesuaian denah / As-Built Diagram & label', 'Denah titik AP, outlet & topologi masih akurat dengan kondisi lapangan'],
                [33, 'Keamanan akses rack, port & data kredensial', 'Rack terkunci, tidak ada password tertulis terbuka / perangkat ilegal'],
                [34, 'Pemaparan hasil PM & umpan balik PIC Sekolah', 'PIC menerima penjelasan hasil PM; cek kebutuhan material/perapihan'],
            ]),
        ];
    }

    // ---------------------------------------------------------------- dokumentasi bulanan
    private static function dokBulanan(): array
    {
        $oknok = ['OK', 'NOK'];
        $rackBefore = $rackAfter = $upsItems = [];
        foreach ([1, 2, 3] as $i) {
            $rackBefore[] = self::ph('b3a_pre'.$i, 'Rack '.$i.' — SEBELUM Perawatan', 'Pintu terbuka, sebelum dibersihkan / dirapihkan.', ['req' => true, 'tall' => true, 'f' => [self::f('awal', 'Debu/Kabel Awal', 'radio', ['Bersih', 'Kotor/Kusut'])]]);
            $rackAfter[] = self::ph('b3a_post'.$i, 'Rack '.$i.' — SESUDAH Perawatan', 'Bersih debu, kabel/label rapi & LED normal.', ['req' => true, 'tall' => true, 'f' => [
                self::f('fan', 'Fan/Kunci', 'radio', $oknok), self::f('suhu', 'Suhu', 'number', [], ['u' => '°C']), self::f('kabel', 'Kabel & Label', 'radio', ['Rapi', 'Tindak Lanjut']),
            ]]);
            $upsItems[] = self::ph('b3b_'.$i, 'UPS Unit '.$i.' — Remote / Self-Test & Fisik', 'Tampilkan % baterai, load, suhu, tegangan & kondisi fisik/kabel.', ['req' => true, 'tall' => true, 'f' => [
                self::f('bat', 'Bat', 'number', [], ['u' => '%']), self::f('load', 'Load', 'number', [], ['u' => '%']), self::f('temp', 'Temp', 'number', [], ['u' => '°C']),
                self::f('st', 'Self-Test', 'radio', ['Pass', 'Fail', 'N/A']), self::f('run', 'Run', 'number', [], ['u' => 'mnt']), self::f('fisik', 'Fisik/Steker/Kipas', 'radio', $oknok),
            ]]);
        }
        $b1 = [];
        foreach (['Router Utama', 'Switch (Core / PoE / Distribusi)', 'Access Point (AP Indoor / Outdoor)', 'UPS (Uninterruptible Power Supply)', 'Rack Wallmount (beserta Fan / PDU)', 'Outlet LAN / Faceplate / Wallplate', 'Perangkat FO (OTB / MC / SFP) [Ops.]', 'Lainnya (ONT / Modem / Patch Panel)'] as $i => $n) {
            $b1[] = ['k' => 'r'.($i + 1), 'l' => $n];
        }

        return [
            self::sec('', [
                self::note('Petunjuk Pengisian PM Bulanan: Unggah screenshot / foto asli pada kotak foto dengan timestamp, label perangkat, & angka terbaca jelas. Formulir ini melengkapi laporan FORM-PM-MONTHLY-SR-01 dan memverifikasi aset secara menyeluruh setiap bulan. Slot foto Per AP (DOK-B4) & Per Outlet (DOK-B5) dapat ditambah sesuai jumlah titik aktual di site. Apabila tidak menggunakan jalur FO, tandai N/A pada DOK-B6.', 'info'),
                ['type' => 'fields', 'cols' => 2, 'items' => [
                    self::f('nama_sekolah', 'Nama Sekolah Rakyat', 'text', [], ['pf' => 'location']), self::f('kode_site', 'Kode Site / ID'),
                    self::f('kota', 'Kota / Kabupaten'), self::f('periode', 'Periode Laporan', 'text', [], ['pf' => 'period']),
                    self::f('engineer', 'Nama Engineer On Site', 'text', [], ['pf' => 'engineer']), self::f('tgl', 'Tgl. Pelaksanaan', 'date', [], ['pf' => 'date']),
                    self::f('pic', 'PIC Sekolah Rakyat'), self::f('kontak', 'No. Telp / Kontak'),
                ]],
                ['type' => 'summary', 'title' => 'RINGKASAN KELENGKAPAN DOKUMENTASI PM BULANAN — 7 BAGIAN UTAMA', 'items' => [
                    ['DOK-B1 [Audit] — Rekap jumlah perangkat & screenshot inventaris', ['b1']],
                    ['DOK-B2 [Remote] — Tren traffic, SLA uptime, speedtest & backup', ['b2a_pri', 'b2b_sla', 'b2c']],
                    ['DOK-B3 [Fisik] — Rack Wallmount (sebelum/sesudah) & UPS 3 unit', ['b3a_pre1', 'b3a_post1', 'b3b_1']],
                    ['DOK-B4 [Per AP] — Foto fisik, LED & sinyal per AP', ['ap_1']],
                    ['DOK-B5 [Outlet] — Foto faceplate, label & LAN tester per outlet', ['ol_1']],
                    ['DOK-B6 [Ops. FO] — OTB, MC/SFP, OPM/DDM & jalur FO', ['fo_a'], 'optional' => true],
                    ['DOK-B7 [Kond.] — Bukti sebelum–sesudah perbaikan', ['b7_1b'], 'optional' => true],
                ]],
            ]),
            self::sec('DOK-B1 | AUDIT JUMLAH PERANGKAT AKTUAL VS INVENTARIS & SCREENSHOT DASHBOARD / TOPOLOGY', [
                ['type' => 'table', 'k' => 'b1t', 'lh' => 'Kategori Perangkat / Aset', 'cols' => [
                    self::c('base', 'Qty Baseline', 'number', [], ['w' => 8]), self::c('akt', 'Qty Aktual', 'number', [], ['w' => 8]),
                    self::c('sel', 'Selisih', 'diff', [], ['a' => 'akt', 'b' => 'base', 'w' => 8]),
                    self::c('baik', 'Baik', 'number', [], ['w' => 7]), self::c('rusak', 'Rusak', 'number', [], ['w' => 7]),
                    self::c('ket', 'Keterangan / Perubahan S/N atau Lokasi', 'text', [], ['w' => 28]),
                ], 'rows' => $b1],
                ['type' => 'photos', 'cols' => 1, 'items' => [self::ph('b1', '1A. Screenshot Dashboard Inventaris / Topology Keseluruhan (NMS / Controller AP — daftar jumlah device, firmware & status) • Rasio 16:9', 'Pastikan jumlah total perangkat terdeteksi (Router, Switch, AP, UPS), versi firmware/OS, uptime, nama site & tanggal capture terbaca jelas.', ['req' => true])]],
                ['type' => 'inline', 'items' => [
                    self::f('b1_sumber', 'Sumber', 'radio', ['NMS NOC', 'Controller AP', 'Keduanya']), self::f('b1_jam', 'Jam Capture', 'time'),
                    self::f('b1_sesuai', 'Kesesuaian Qty', 'radio', ['Sesuai', 'Ada Selisih*']),
                ]],
                ['type' => 'inline', 'items' => [self::f('b1_fw', 'Firmware / OS Audit', 'radio', ['Semua Up-to-date', 'Perlu Upgrade']), self::f('b1_fw_ket', 'Sebutkan')]],
                self::note('*Apabila terdapat selisih jumlah perangkat, kerusakan fisik, atau pergantian serial number (S/N) selama bulan berjalan, wajib mencatat kronologi pada FORM-PM-MONTHLY-SR-01 dan melampirkan foto pada DOK-B7.', 'plain'),
            ]),
            self::sec('BAGIAN B [REMOTE & TREN] • GRAFIK TRAFFIC 30 HARI, UPTIME SLA, SPEEDTEST & BACKUP KONFIGURASI', [
                self::note('DOK-B2A | Screenshot Grafik Tren Traffic Bulanan (Periode 30 Hari — Primary & Secondary)  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => [
                    self::ph('b2a_pri', 'Tren 30 Hari — Link PRIMARY (Utama)', 'Perlihatkan rentang tanggal 1 bulan penuh, Avg/Max RX-TX & utilisasi puncak.', ['req' => true, 'f' => [
                        self::f('prov', 'Prov / Bandwidth'), self::f('avg', 'Avg RX/TX (Mbps)'), self::f('max', 'Max RX/TX (Mbps)'),
                        self::f('util', 'Utilisasi Puncak', 'number', [], ['u' => '%']), self::f('nilai', 'Penilaian', 'radio', ['Normal', 'Bottleneck']),
                    ]]),
                    self::ph('b2a_sec', 'Tren 30 Hari — Link SECONDARY (Backup)', 'Catat jumlah kejadian failover selama bulan berjalan.', ['f' => [
                        self::f('prov', 'Prov / Bandwidth'), self::f('avg', 'Avg RX/TX (Mbps)'), self::f('max', 'Max RX/TX (Mbps)'),
                        self::f('fail', 'Insiden Failover', 'number', [], ['u' => 'kali']), self::f('nilai', 'Penilaian', 'radio', ['Normal', 'Evaluasi']),
                    ]]),
                ]],
                self::note('DOK-B2B | Screenshot Uptime / SLA Availability Bulanan & Uji Speedtest / Situs Periode Bulanan  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => [
                    self::ph('b2b_sla', 'Laporan SLA / Uptime ICMP & Log Error Bulanan', 'Tampilkan % availability, jumlah downtime & rata-rata latency/loss.', ['req' => true, 'f' => [
                        self::f('pri', 'Availability Primary', 'number', [], ['u' => '%']), self::f('sec', 'Availability Secondary', 'number', [], ['u' => '%']),
                        self::f('down', 'Total Downtime', 'number', [], ['u' => 'mnt']), self::f('tiket', 'Jml Tiket', 'number'),
                        self::f('sla', 'Status SLA', 'radio', ['Tercapai', 'Di Bawah Target']),
                    ]]),
                    self::ph('b2b_spd', 'Speedtest & Ringkasan Akses Situs (Bulanan)', 'Dapat berupa kolase speedtest puncak + tabel/log akses situs kritis.', ['f' => [
                        self::f('dl', 'Speedtest D', 'number', [], ['u' => 'Mbps']), self::f('ul', 'Speedtest U', 'number', [], ['u' => 'Mbps']), self::f('ping', 'Ping', 'number', [], ['u' => 'ms']),
                        self::f('situs', 'Akses Situs OK', 'number', [], ['u' => '/ 7']), self::f('dns', 'DNS Filter', 'radio', ['Aktif', 'NOK']), self::f('eval', 'Evaluasi Performa', 'radio', ['Stabil', 'Perlu Optimasi']),
                    ]]),
                ]],
                self::note('DOK-B2C | Bukti Backup Konfigurasi Perangkat & Sinkronisasi Sistem (NTP / Log / User Access)  (REMOTE • WAJIB)', 'sub'),
                ['type' => 'photos', 'cols' => 1, 'items' => [self::ph('b2c', 'Screenshot daftar file backup konfigurasi (Router, Switch, Controller AP) & audit keamanan dasar • Rasio 16:9', 'Pastikan nama file bertanggal bulan berjalan, ukuran file > 0 KB, serta tersimpan pada repositori pusat / Nextcloud / server NOC.', ['req' => true])]],
                ['type' => 'inline', 'items' => [
                    self::f('c_cakupan', 'Cakupan Backup', 'checks', ['Router', 'Switch 1–4', 'Controller/AP', 'Konfig UPS']), self::f('c_tgl', 'Tgl Backup', 'date'),
                ]],
                ['type' => 'inline', 'items' => [
                    self::f('c_ntp', 'NTP Sinkron', 'radio', $oknok), self::f('c_syslog', 'Syslog', 'radio', $oknok),
                    self::f('c_user', 'Password/User Audit', 'radio', ['Sesuai', 'Ubah']), self::f('c_arsip', 'Arsip Pusat', 'radio', ['Tersimpan', 'Belum']),
                ]],
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('c_folder', 'Nama Folder / File Arsip Backup')]],
                self::note('*Catatan keamanan: hindari menampilkan kredensial/password dalam bentuk teks terbuka pada screenshot backup atau syslog yang dilampirkan pada laporan eksternal.', 'plain'),
            ], true),
            self::sec('BAGIAN C [FISIK RACK & UPS] • PERAWATAN RACK WALLMOUNT (SEBELUM / SESUDAH) & PEMERIKSAAN UPS (3 UNIT)', [
                self::note('DOK-B3A | Foto Kondisi Rack Wallmount 1–3 — Sebelum vs Sesudah Perawatan / Pembersihan  (FISIK • WAJIB 3 RACK)', 'sub'),
                ['type' => 'photos', 'cols' => 3, 'items' => $rackBefore],
                ['type' => 'photos', 'cols' => 3, 'items' => $rackAfter],
                self::note('DOK-B3B | Dokumentasi UPS Bulanan (3 Unit — Status Remote, Battery Health & Kondisi Fisik)  (FISIK + REMOTE • 3 UNIT)', 'sub'),
                ['type' => 'photos', 'cols' => 3, 'items' => $upsItems],
                self::note('RINGKASAN HASIL PENGUKURAN LISTRIK, GROUNDING & UJI BATERAI BULANAN', 'sub'),
                ['type' => 'table', 'k' => 'lis', 'lh' => 'Titik / Unit', 'nonum' => true, 'rows' => [['k' => 'u1', 'l' => 'UPS 1 / Rack 1'], ['k' => 'u2', 'l' => 'UPS 2 / Rack 2'], ['k' => 'u3', 'l' => 'UPS 3 / Rack 3']], 'cols' => [
                    self::c('mode', 'Mode Daya', 'radio', ['PLN', 'Bat', 'Bypass'], ['w' => 12, 'stack' => true]),
                    self::c('vin', 'In', 'number', [], ['u' => 'V', 'w' => 7]), self::c('vout', 'Out', 'number', [], ['u' => 'V', 'w' => 7]),
                    self::c('hz', 'Frekuensi', 'number', [], ['u' => 'Hz', 'w' => 8]), self::c('ng', 'Grounding (N-G)', 'number', [], ['u' => 'V', 'w' => 9]),
                    self::c('bat', 'Kondisi Baterai', 'radio', ['Baik', 'Drop/Ganti'], ['w' => 12, 'stack' => true]),
                    self::c('status', 'Status', 'radio', $oknok, ['w' => 8, 'stack' => true]),
                ]],
            ], true),
            self::sec('BAGIAN D [PER ACCESS POINT] • DOKUMENTASI FISIK, LED & UJI SINYAL PER ACCESS POINT', [
                self::note('Setiap slot foto wajib menunjukkan mounting/casing AP, kondisi fisik pasca-bersih debu, dan indikator LED menyala. Tekan "Tambah slot AP" bila jumlah AP melebihi slot yang tersedia. Jika slot terakhir tidak terpakai, kosongkan.', 'info'),
                self::note('DOK-B4 | Foto Fisik & Catatan Performa Per Access Point (gunakan 1 slot per unit AP)', 'sub'),
                self::dynPhotos('ap', 'AP #', ['n' => 6, 'max' => 60], 'Terlihat posisi pemasangan (plafon/dinding), casing bersih & LED status.', [
                    self::f('nama', 'Nama/ID'), self::f('area', 'Area'), self::f('mac', 'MAC/IP'), self::f('swport', 'Sw/Port'),
                    self::f('mount', 'Mounting', 'radio', ['Kokoh', 'Kendor']), self::f('bersih', 'Bersih', 'radio', ['Ya', 'Tidak']), self::f('led', 'LED', 'radio', $oknok),
                    self::f('rssi', 'RSSI', 'number', [], ['u' => 'dBm']), self::f('dl', 'Spd Down', 'number', [], ['u' => 'Mbps']), self::f('ul', 'Spd Up', 'number', [], ['u' => 'Mbps']),
                    self::f('hasil', 'Hasil', 'radio', $oknok),
                ]),
            ], true),
            self::sec('BAGIAN E [PER OUTLET LAN] • DOKUMENTASI FISIK FACEPLATE, LABELING & UJI KONEKSI PER OUTLET', [
                self::note('Foto menampilkan kondisi fisik faceplate/keystone & label ID yang terbaca; disarankan foto berdampingan / kolase dengan hasil LAN Tester (pin 1–8) atau indikator Link Speed laptop. Tekan "Tambah slot Outlet" bila titik melebihi slot yang tersedia.', 'info'),
                self::note('DOK-B5 | Foto Fisik Wallplate / Keystone, Label & Verifikasi Koneksi Per Outlet', 'sub'),
                self::dynPhotos('ol', 'OUTLET #', ['n' => 8, 'max' => 100], 'Fisik terpasang rapat + label ID jelas + hasil uji (ops. kolase).', [
                    self::f('nama', 'ID'), self::f('ruang', 'Ruang'), self::f('swport', 'Sw/Port'),
                    self::f('fisik', 'Fisik', 'radio', $oknok), self::f('label', 'Label', 'radio', ['Jelas', 'Pudar']),
                    self::f('tester', 'Tester/Link', 'radio', ['Pass/1G', '100M', 'Open/Short/Fail']), self::f('hasil', 'Hasil', 'radio', $oknok),
                ]),
            ], true),
            self::sec('BAGIAN F [OPSIONAL — FIBER OPTIC] • DOKUMENTASI OTB, MEDIA CONVERTER/SFP, REDAMAN OPM/DDM & JALUR KABEL FO', [
                ['type' => 'inline', 'items' => [self::f('fo_status', 'Status Infrastruktur Fiber Optic (FO) di Site', 'radio', ['TIDAK ADA FO / N/A (kosongkan bagian ini)', 'ADA JALUR FO (wajib lengkapi DOK-B6)'])]],
                self::note('DOK-B6 | Foto Infrastruktur Fiber Optic (OTB, MC/SFP, Pengukuran OPM/DDM & Jalur Kabel)  (OPSIONAL FO)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => [
                    self::ph('fo_a', '6A. OTB / Roset / Closure FO (Bagian Dalam & Label)', 'Perlihatkan pigtail, adapter/coupler, tray rapi & label core.', ['f' => [
                        self::f('lokasi', 'Lokasi'), self::f('core', 'Core Aktif'), self::f('kondisi', 'Kondisi', 'radio', ['Rapi & Tertutup', 'Perlu Perapihan', 'Rusak']),
                    ]]),
                    self::ph('fo_b', '6B. Media Converter (MC) / Modul SFP Transceiver', 'Pastikan LED PWR, FX/Link tidak LOS/merah & patchcord tidak tertekuk.', ['f' => [
                        self::f('perangkat', 'Perangkat', 'radio', ['MC', 'SFP']), self::f('tipe', 'Tipe', 'radio', ['SM', 'MM']), self::f('led', 'LED FX/LOS', 'radio', ['Normal', 'Merah / LOS / Flapping']),
                    ]]),
                    self::ph('fo_c', '6C. Bukti Pengukuran OPM / Power Meter atau DDM-DOM', 'Perlihatkan panjang gelombang (1310/1490/1550 nm) & angka dBm.', ['f' => [
                        self::f('metode', 'Metode', 'radio', ['OPM Fisik', 'DDM/DOM CLI/NMS']), self::f('hasil', 'Hasil vs Baseline', 'radio', ['Normal', 'Redaman Turun (>2 dB)']),
                    ]]),
                    self::ph('fo_d', '6D. Jalur Kabel FO (Conduit / Tray / Outdoor / Tiang)', 'Perlihatkan klem, pelindung pipa/conduit, tidak terkelupas/tertekuk tajam.', ['f' => [
                        self::f('segmen', 'Segmen', 'radio', ['Indoor', 'Outdoor / Antargedung']), self::f('fisik', 'Kondisi Fisik', 'radio', ['Aman', 'Rawan Terjepit/Putus']),
                    ]]),
                ]],
                self::note('TABEL LOG PENGUKURAN REDAMAN OPTIK (OPM / DDM) — KOMPARASI BULANAN', 'sub'),
                ['type' => 'table', 'k' => 'opt', 'lh' => 'No', 'dyn' => ['n' => 4, 'max' => 12, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('titik', 'Titik Link / Nama Core FO', 'text', [], ['w' => 24]), self::c('lam', 'λ', 'number', [], ['u' => 'nm', 'w' => 8]),
                    self::c('lalu', 'Bln. Lalu', 'number', [], ['u' => 'dBm', 'w' => 10]), self::c('ini', 'Bln. Ini', 'number', [], ['u' => 'dBm', 'w' => 10]),
                    self::c('sel', 'Selisih', 'diff', [], ['a' => 'ini', 'b' => 'lalu', 'u' => 'dB', 'w' => 8]), self::c('status', 'Status', 'radio', $oknok, ['w' => 9, 'stack' => true]),
                ]],
                self::note('Catatan Penanganan Kabel FO: jaga radius tekukan kabel FO (jangan ditekuk patah / terjepit pintu rack), gunakan tutup pelindung (dust cap) pada port SFP/adapter yang tidak terpakai, dan hindari menatap langsung ujung konektor atau patchcord FO yang sedang aktif memancarkan laser.', 'info'),
            ], true),
            self::sec('BAGIAN G [KONDISIONAL & PENGESAHAN] • DOKUMENTASI SEBELUM–SESUDAH PERBAIKAN, REKOMENDASI & PENGESAHAN BULANAN', [
                ['type' => 'inline', 'items' => [self::f('b7_status', 'Status Temuan / Perbaikan Bulan Ini', 'radio', ['NIHIL TEMUAN (normal — DOK-B7A kosong)', 'ADA TEMUAN / TINDAKAN PERBAIKAN (wajib isi DOK-B7A)'])]],
                self::note('DOK-B7A | Foto / Screenshot Temuan & Perbaikan (pasangan sebelum vs sesudah)  (WAJIB JIKA NOK)', 'sub'),
                ['type' => 'photos', 'cols' => 2, 'items' => array_merge(...array_map(fn ($i) => [
                    self::ph('b7_'.$i.'a', 'Kasus #'.$i.' — SEBELUM (Temuan / Kondisi Awal)', 'Foto/screenshot kondisi sebelum perbaikan.', ['f' => [self::f('tiket', 'No. Tiket'), self::f('titik', 'Perangkat/Titik'), self::f('temuan', 'Temuan')]]),
                    self::ph('b7_'.$i.'b', 'Kasus #'.$i.' — SESUDAH (Hasil Perbaikan / Verifikasi)', "Isi 'Dalam Proses / Tiket Open' bila belum selesai.", ['f' => [self::f('tindak', 'Tindakan'), self::f('status', 'Status', 'radio', ['Closed', 'Open'])]]),
                ], [1, 2, 3, 4]))],
                self::note('REKOMENDASI PREVENTIF & KEBUTUHAN SUKU CADANG PERIODE BERIKUTNYA   (Prioritas: T = Tinggi / berisiko downtime • S = Sedang / periode bulan depan • R = Rendah / monitoring rutin)', 'sub'),
                ['type' => 'table', 'k' => 'rek', 'lh' => 'No', 'dyn' => ['n' => 3, 'max' => 10, 'prefix' => '', 'pad' => 0], 'cols' => [
                    self::c('uraian', 'Uraian Rekomendasi / Part / Perbaikan', 'textarea', [], ['w' => 40]), self::c('prio', 'Prioritas', 'radio', ['T', 'S', 'R'], ['w' => 8]),
                    self::c('pic', 'PIC Tindak Lanjut', 'radio', ['EOS', 'SD', 'NOC'], ['w' => 14, 'stack' => true]), self::c('target', 'Target Selesai', 'date', [], ['w' => 12]),
                ]],
                ['type' => 'fields', 'cols' => 1, 'items' => [self::f('tautan', 'Tautan Folder Arsip / Portal Pelaporan Bulanan')]],
                self::sign('sig', [
                    ['t' => 'Dilaksanakan & Disusun Oleh,', 'r' => 'Engineer On Site (EOS)', 's' => '(Tanda Tangan & Nama Jelas)'],
                    ['t' => 'Diperiksa & Disetujui Oleh,*', 'r' => 'PIC Sekolah Rakyat', 's' => '(Tanda Tangan, Nama & Stempel)'],
                    ['t' => 'Diverifikasi Oleh,', 'r' => 'Supervisor / Coord. Service Delivery', 's' => '(Verifikasi & Arsip Bulanan)'],
                ], true),
                self::note('*Untuk laporan PM Bulanan, tanda tangan PIC Sekolah Rakyat (serta stempel sekolah bila tersedia) wajib dilengkapi bersama laporan utama FORM-PM-MONTHLY-SR-01 sebagai bukti penyelesaian kunjungan bulanan.', 'plain'),
            ], true),
        ];
    }

    private static function dynPhotos(string $k, string $prefix, array $dyn, string $hint, array $fields): array
    {
        return ['type' => 'photos', 'cols' => 2, 'dyn' => ['k' => $k, 'prefix' => $prefix, 'n' => $dyn['n'], 'max' => $dyn['max'], 'pad' => 2, 'hint' => $hint, 'f' => $fields]];
    }

    // ---------------------------------------------------------------- perluasan (baris/slot dinamis)
    /** Jumlah baris/slot yang ditampilkan untuk blok dinamis: terbesar dari nilai tersimpan, isian terakhir, dan jumlah awal. */
    public static function dynCount(string $key, array $dyn, array $data, array $photoSlots = []): int
    {
        $n = (int) ($data[$key.'._n'] ?? 0);
        $last = 0;
        foreach ($data as $k => $v) {
            if (str_starts_with($k, $key.'.') && preg_match('/^'.preg_quote($key, '/').'\.(\d+)\./', $k, $m) && $v !== '' && $v !== [] && $v !== null) {
                $last = max($last, (int) $m[1]);
            }
        }
        foreach ($photoSlots as $s) {
            if (preg_match('/^'.preg_quote($key, '/').'_(\d+)$/', $s, $m)) {
                $last = max($last, (int) $m[1]);
            }
        }

        return min((int) $dyn['max'], max($n, $last, (int) $dyn['n']));
    }

    /** Daftar slot foto: kunci => [label, wajib]. Termasuk slot dinamis sampai batas maksimum. */
    /** Kunci slot unggah tanda tangan untuk kolom ke-$i pada blok pengesahan $k. */
    public static function signSlot(string $k, int $i): string
    {
        return 'ttd_'.strtolower(preg_replace('/[^a-z0-9]+/i', '_', $k)).'_'.$i;
    }

    public static function photoSlots(string $form, ?array $cfg = null): array
    {
        $out = [];
        foreach (self::schema($form, $cfg) as $s) {
            foreach ($s['blocks'] as $b) {
                if (($b['type'] ?? '') === 'sign') { // slot unggah tanda tangan per kolom pengesahan
                    foreach ($b['cols'] as $i => $c) {
                        $out[self::signSlot($b['k'], $i + 1)] = ['l' => 'Tanda tangan — '.preg_replace('/\s+/', ' ', trim($c['r'])), 'req' => false];
                    }
                    continue;
                }
                if (($b['type'] ?? '') !== 'photos') {
                    continue;
                }
                foreach ($b['items'] ?? [] as $it) {
                    $out[$it['k']] = ['l' => $it['l'], 'req' => ! empty($it['req'])];
                }
                if (isset($b['dyn'])) {
                    for ($i = 1; $i <= $b['dyn']['max']; $i++) {
                        $out[$b['dyn']['k'].'_'.$i] = ['l' => $b['dyn']['prefix'].str_pad((string) $i, $b['dyn']['pad'], '0', STR_PAD_LEFT), 'req' => false];
                    }
                }
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- kunci yang diizinkan & sanitasi
    /** key => ['t'=>tipe, 'o'=>opsi] untuk semua isian pada formulir. */
    public static function allowed(string $form, ?array $cfg = null): array
    {
        $ck = $form.'|'.($cfg ? md5(json_encode($cfg)) : '');
        if (isset(self::$allowedCache[$ck])) {
            return self::$allowedCache[$ck];
        }
        $a = [];
        $add = function (string $key, array $f) use (&$a) {
            $t = $f['t'] ?? 'text';
            if (in_array($t, ['none', 'diff'], true)) {
                return;
            }
            if ($t === 'pair') {
                $a[$key.'_a'] = ['t' => 'number', 'o' => []];
                $a[$key.'_b'] = ['t' => 'number', 'o' => []];

                return;
            }
            $a[$key] = ['t' => $t, 'o' => $f['o'] ?? []];
        };
        foreach (self::schema($form, $cfg) as $s) {
            foreach ($s['blocks'] as $b) {
                switch ($b['type']) {
                    case 'fields':
                    case 'inline':
                        foreach ($b['items'] as $f) {
                            $add($f['k'], $f);
                        }
                        break;
                    case 'table':
                        $rows = $b['rows'] ?? [];
                        if (isset($b['dyn'])) {
                            $a[$b['k'].'._n'] = ['t' => 'number', 'o' => []];
                            $rows = array_map(fn ($i) => ['k' => (string) $i], range(1, $b['dyn']['max']));
                        }
                        foreach ($rows as $r) {
                            if (! empty($r['ltext'])) {
                                $a[$b['k'].'.'.$r['k'].'.'.$r['ltext']] = ['t' => 'text', 'o' => []];
                            }
                            foreach ($b['cols'] as $c) {
                                $cc = array_merge($c, $r['ov'][$c['k']] ?? []);
                                $add($b['k'].'.'.$r['k'].'.'.$c['k'], $cc);
                            }
                        }
                        break;
                    case 'checklist':
                        foreach ($b['groups'] as $g) {
                            foreach ($g['items'] as $it) {
                                $a[$b['k'].'.'.$it['k']] = ['t' => 'radio', 'o' => ['ok', 'nok', 'na']];
                                $a[$b['k'].'.'.$it['k'].'.n'] = ['t' => 'text', 'o' => []];
                            }
                        }
                        break;
                    case 'photos':
                        foreach ($b['items'] ?? [] as $it) {
                            foreach ($it['f'] ?? [] as $f) {
                                $add($it['k'].'.'.$f['k'], $f);
                            }
                        }
                        if (isset($b['dyn'])) {
                            $d = $b['dyn'];
                            $a[$d['k'].'._n'] = ['t' => 'number', 'o' => []];
                            for ($i = 1; $i <= $d['max']; $i++) {
                                foreach ($d['f'] as $f) {
                                    $add($d['k'].'.'.$i.'.'.$f['k'], $f);
                                }
                            }
                        }
                        break;
                    case 'sign':
                        foreach ($b['cols'] as $i => $_) {
                            $a[$b['k'].'.'.($i + 1).'.nama'] = ['t' => 'text', 'o' => []];
                            $a[$b['k'].'.'.($i + 1).'.tgl'] = ['t' => 'date', 'o' => []];
                            if ($b['time']) {
                                $a[$b['k'].'.'.($i + 1).'.jam'] = ['t' => 'time', 'o' => []];
                            }
                        }
                        break;
                }
            }
        }

        return self::$allowedCache[$ck] = $a;
    }

    /** Bersihkan masukan: hanya kunci yang dikenal, nilai dipaksa sesuai tipenya. */
    public static function sanitize(string $form, array $in, ?array $cfg = null): array
    {
        $out = [];
        foreach (self::allowed($form, $cfg) as $k => $spec) {
            if (! array_key_exists($k, $in)) {
                continue;
            }
            $v = $in[$k];
            $t = $spec['t'];
            if ($t === 'checks') {
                $vals = is_array($v) ? array_values(array_unique(array_filter($v, 'is_string'))) : [];
                $vals = array_values(array_intersect($spec['o'], $vals));
                if ($vals) {
                    $out[$k] = $vals;
                }
                continue;
            }
            if (is_array($v)) {
                continue;
            }
            $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v));
            if ($v === '') {
                continue;
            }
            switch ($t) {
                case 'number':
                    $n = str_replace(',', '.', $v);
                    if (! is_numeric($n) || abs((float) $n) > 1e9) {
                        continue 2;
                    }
                    $v = rtrim(rtrim(number_format((float) $n, 4, '.', ''), '0'), '.');
                    if ($v === '' || $v === '-') {
                        $v = '0';
                    }
                    break;
                case 'date':
                    $d = \DateTime::createFromFormat('Y-m-d', $v);
                    if (! $d || $d->format('Y-m-d') !== $v) {
                        continue 2;
                    }
                    break;
                case 'time':
                    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
                        continue 2;
                    }
                    break;
                case 'radio':
                    if (! in_array($v, $spec['o'], true)) {
                        continue 2;
                    }
                    break;
                case 'check':
                    $v = $v === '1' ? '1' : '';
                    if ($v === '') {
                        continue 2;
                    }
                    break;
                case 'textarea':
                    $v = mb_substr($v, 0, 3000);
                    break;
                default:
                    $v = mb_substr($v, 0, 300);
            }
            $out[$k] = $v;
        }

        return $out;
    }

    /** Isian bawaan dari data laporan/lokasi/pengguna. */
    public static function defaults(string $form, array $ctx, ?array $cfg = null): array
    {
        $map = ['location' => $ctx['location'] ?? '', 'engineer' => $ctx['engineer'] ?? '', 'date' => $ctx['date'] ?? '', 'period' => $ctx['period'] ?? ''];
        $out = [];
        foreach (self::schema($form, $cfg) as $s) {
            foreach ($s['blocks'] as $b) {
                foreach ($b['items'] ?? [] as $f) {
                    if (isset($f['pf']) && ($map[$f['pf']] ?? '') !== '') {
                        $out[$f['k']] = $map[$f['pf']];
                    }
                }
            }
        }

        return $out;
    }


    /** Slot foto wajib (req) yang belum terisi pada formulir dokumentasi. */
    public static function missingPhotos(string $dokForm, array $slotsFilled, ?array $cfg = null): array
    {
        $out = [];
        foreach (self::photoSlots($dokForm, $cfg) as $k => $m) {
            if ($m['req'] && ! in_array($k, $slotsFilled, true)) {
                $out[] = $m['l'];
            }
        }

        return $out;
    }

    /** Hitung hari-hari pada rekap harian: nilai ✓ / ✗ / F / — per baris monitoring. */
    public static function recapCell(array $d, string $row): string
    {
        $cl = fn (string $k) => $d['cl.'.$k] ?? null;
        $mark = fn ($v) => $v === 'ok' ? '✓' : ($v === 'nok' ? '✗' : ($v === 'na' ? '—' : ''));
        if (preg_match('/^(\d+)$/', $row)) {
            return $mark($cl($row));
        }
        switch ($row) {
            case 'M1':
                $st = array_filter(array_map(fn ($k) => $d['dev.'.$k.'.status'] ?? null, ['router', 'switch', 'ap', 'ups', 'pupr']));
                if (! $st) {
                    return '';
                }
                $bad = array_filter($st, fn ($v) => in_array($v, ['Down', 'Alarm/Off'], true));

                return $bad ? '✗' : '✓';
            case 'M2':
                $r = $d['routing'] ?? null;
                $l = [$d['trf.pri.status'] ?? null, $d['trf.sec.status'] ?? null];
                if ($r === null && ! array_filter($l)) {
                    return '';
                }
                if ($r && str_starts_with($r, 'Failover')) {
                    return 'F';
                }

                return in_array('Down', $l, true) ? '✗' : '✓';
            case 'M3':
                $st = array_filter(array_map(fn ($i) => $d['situs.s'.$i.'.status'] ?? null, range(1, 7)));
                if (! $st) {
                    return '';
                }

                return array_filter($st, fn ($v) => $v === 'Gagal') ? '✗' : '✓';
        }

        return '';
    }

    public static function recapRows(): array
    {
        $rows = [
            ['M1', 'Status Perangkat: Router, Switch, AP, UPS & PUPR (All UP)'],
            ['M2', 'Traffic Link Primary & Secondary normal (tanpa failover)'],
            ['M3', 'Pengetesan akses situs kritis berjalan normal'],
        ];
        foreach (self::harianChecklistItems() as $k => $t) {
            $rows[] = [(string) $k, $t];
        }

        return $rows;
    }

    public static function harianChecklistItems(): array
    {
        $o = [];
        foreach (self::harianChecklist() as $g) {
            foreach ($g['items'] as $it) {
                $o[(int) $it['k']] = $it['i'];
            }
        }

        return $o;
    }

    /** Hitung ulang hasil rekap untuk tabel/blok tertentu. */
    public static function tally(array $data, string $table, string $col = 'status'): array
    {
        $ok = $nok = 0;
        foreach ($data as $k => $v) {
            if (preg_match('/^'.preg_quote($table, '/').'\.\d+\.'.preg_quote($col, '/').'$/', $k)) {
                $v === 'OK' ? $ok++ : ($v === 'NOK' ? $nok++ : null);
            }
        }

        return ['ok' => $ok, 'nok' => $nok, 'total' => $ok + $nok];
    }
}
