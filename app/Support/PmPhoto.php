<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Pengolah foto laporan PM: perkecil, koreksi orientasi, simpan sebagai JPEG ringan. */
class PmPhoto
{
    public const MAX_SIDE = 1600;

    /** @return array{0:string,1:int,2:int,3:string} [bytes, lebar, tinggi, mime] */
    public static function process(UploadedFile $file): array
    {
        $raw = (string) file_get_contents($file->getRealPath());
        $info = @getimagesizefromstring($raw);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new \RuntimeException('Berkas bukan gambar JPG, PNG, atau WebP yang valid.');
        }
        if (! function_exists('imagecreatefromstring')) {
            return [$raw, (int) $info[0], (int) $info[1], $info['mime']]; // tanpa GD: simpan apa adanya
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            throw new \RuntimeException('Gambar tidak dapat dibaca.');
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file->getRealPath());
            $rot = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
            if ($rot) {
                $img = imagerotate($img, $rot, 0) ?: $img;
            }
        }

        return self::encode($img, self::MAX_SIDE, 82);
    }

    /** Data URI + ukuran untuk disisipkan ke HTML/PDF (maks. sisi $max px). */
    public static function dataUri(string $absPath, int $max = 900): ?array
    {
        if (! is_file($absPath)) {
            return null;
        }
        $raw = (string) file_get_contents($absPath);
        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($raw))) {
            [$bytes, $w, $h, $mime] = self::encode($img, $max, 78);
        } else {
            $i = @getimagesizefromstring($raw);
            [$bytes, $w, $h, $mime] = [$raw, (int) ($i[0] ?? 800), (int) ($i[1] ?? 450), $i['mime'] ?? 'image/jpeg'];
        }

        return ['src' => 'data:'.$mime.';base64,'.base64_encode($bytes), 'w' => $w, 'h' => $h];
    }

    private static function encode($img, int $max, int $q): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        // ratakan di atas latar putih dulu (PNG/WebP transparan, mis. tanda tangan, tidak boleh menjadi hitam)
        $bg = imagecreatetruecolor($w, $h);
        imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
        imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
        $r = min(1, $max / max($w, $h));
        if ($r < 1) {
            $nw = max(1, (int) round($w * $r));
            $nh = max(1, (int) round($h * $r));
            $dst = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($dst, $bg, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $bg = $dst;
            [$w, $h] = [$nw, $nh];
        }
        ob_start();
        imagejpeg($bg, null, $q);
        $bytes = (string) ob_get_clean();

        return [$bytes, $w, $h, 'image/jpeg'];
    }
}
