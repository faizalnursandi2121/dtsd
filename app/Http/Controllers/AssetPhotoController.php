<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Foto bukti pengecekan (audit 3 bulanan) per item asset, untuk kategori yang uses_photo. */
class AssetPhotoController extends Controller
{
    public const MAX_PER_ASSET = 30;
    public const AUDIT_MONTHS = 3;

    /** Aturan validasi unggahan; dipakai juga oleh form Tambah Asset. */
    public static function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:200'],
            'taken_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /** Simpan berkas ke disk privat (tidak bisa dibuka lewat URL langsung). */
    public static function save(Asset $asset, array $files, ?string $caption, string $takenOn, $user): int
    {
        $n = 0;
        foreach ($files as $file) {
            $path = $file->storeAs('asset-photos/'.$asset->id, Str::uuid().'.'.$file->extension(), 'local');
            AssetPhoto::create([
                'asset_id' => $asset->id, 'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'caption' => $caption ?: null, 'taken_on' => $takenOn, 'uploaded_by' => $user->id,
            ]);
            $n++;
        }
        if ($n > 0) {
            ActivityLog::record('tambah', 'Foto Asset', $asset->id, "Mengunggah {$n} foto pengecekan: ".$asset->label(), $asset->location->region_id);
        }

        return $n;
    }

    private function authorizeAsset(Request $r, Asset $asset): void
    {
        abort_unless(Asset::visibleTo($r->user())->whereKey($asset->id)->exists(), 403);
        abort_unless($asset->subCategory->category->uses_photo, 404);
    }

    public function index(Request $request, Asset $asset)
    {
        $this->authorizeAsset($request, $asset);
        $asset->load('subCategory.category', 'location.region', 'manager', 'photos.uploader');

        $last = $asset->photos->max('taken_on');
        $due = $last?->copy()->addMonths(self::AUDIT_MONTHS);
        $today = now()->startOfDay();
        if (! $last) {
            $audit = ['label' => 'Belum ada foto', 'tone' => 'bg-slate-100 text-slate-600'];
        } elseif ($today->gt($due)) {
            $audit = ['label' => 'Audit terlambat', 'tone' => 'bg-red-50 text-red-700'];
        } elseif ($today->diffInDays($due) <= 14) {
            $audit = ['label' => 'Audit segera jatuh tempo', 'tone' => 'bg-amber-50 text-amber-700'];
        } else {
            $audit = ['label' => 'Audit terpenuhi', 'tone' => 'bg-emerald-50 text-emerald-700'];
        }

        return view('assets.photos', [
            'asset' => $asset, 'category' => $asset->subCategory->category, 'photos' => $asset->photos,
            'last' => $last, 'due' => $due, 'audit' => $audit, 'max' => self::MAX_PER_ASSET,
        ]);
    }

    public function store(Request $request, Asset $asset)
    {
        $this->authorizeAsset($request, $asset);
        $request->validate(self::rules());
        $files = $request->file('photos');
        if ($asset->photos()->count() + count($files) > self::MAX_PER_ASSET) {
            return back()->withErrors(['photos' => 'Maksimal '.self::MAX_PER_ASSET.' foto per item. Hapus foto lama yang tidak diperlukan.'])->withInput();
        }
        $n = self::save($asset, $files, $request->input('caption'), $request->input('taken_on'), $request->user());

        return redirect()->route('assets.photos', $asset)->with('success', "{$n} foto berhasil diunggah.");
    }

    public function destroy(Request $request, AssetPhoto $photo)
    {
        $asset = Asset::findOrFail($photo->asset_id);
        $this->authorizeAsset($request, $asset);
        Storage::disk('local')->delete($photo->path);
        $photo->delete();
        ActivityLog::record('hapus', 'Foto Asset', $asset->id, 'Menghapus foto pengecekan: '.$asset->label(), $asset->location->region_id);

        return redirect()->route('assets.photos', $asset)->with('success', 'Foto dihapus.');
    }

    /** Tampilkan berkas hanya untuk user yang berhak (bukan URL publik). */
    public function file(Request $request, AssetPhoto $photo)
    {
        $asset = Asset::findOrFail($photo->asset_id);
        $this->authorizeAsset($request, $asset);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, null, [
            'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
