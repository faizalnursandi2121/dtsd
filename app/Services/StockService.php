<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu-satunya jalan mengubah jumlah asset. Baris asset dikunci agar stok tidak bisa minus. */
class StockService
{
    public static function apply(Asset $asset, string $type, int $qty, string $date, ?string $notes, User $by): StockTransaction
    {
        return DB::transaction(function () use ($asset, $type, $qty, $date, $notes, $by) {
            $a = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $before = (int) $a->quantity;
            $after = $type === 'Masuk' ? $before + $qty : $before - $qty;

            if ($after < 0) {
                throw ValidationException::withMessages(['quantity' => "Stok tidak cukup. Stok saat ini {$before}."]);
            }
            if ($a->serial_number && $after > 1) {
                throw ValidationException::withMessages(['quantity' => 'Item ber-Serial Number maksimal 1 unit.']);
            }

            $a->quantity = $after;
            $a->save();

            return StockTransaction::create([
                'asset_id' => $a->id, 'type' => $type, 'quantity' => $qty, 'trx_date' => $date,
                'location_id' => $a->location_id, 'manager_id' => $a->manager_id,
                'stock_before' => $before, 'stock_after' => $after,
                'notes' => $notes, 'created_by' => $by->id,
            ]);
        });
    }

    /** Membatalkan transaksi: stok dikembalikan, riwayat tetap tersimpan. */
    public static function void(StockTransaction $trx, string $reason, User $by): StockTransaction
    {
        return DB::transaction(function () use ($trx, $reason, $by) {
            $t = StockTransaction::whereKey($trx->id)->lockForUpdate()->firstOrFail();
            if ($t->voided_at) {
                throw ValidationException::withMessages(['void' => 'Transaksi ini sudah dibatalkan.']);
            }
            $a = Asset::withTrashed()->whereKey($t->asset_id)->lockForUpdate()->firstOrFail();
            $after = $t->type === 'Masuk' ? $a->quantity - $t->quantity : $a->quantity + $t->quantity;

            if ($after < 0) {
                throw ValidationException::withMessages(['void' => 'Tidak bisa dibatalkan: stok saat ini sudah lebih kecil dari jumlah transaksi.']);
            }
            if ($a->serial_number && $after > 1) {
                throw ValidationException::withMessages(['void' => 'Tidak bisa dibatalkan: item ber-Serial Number maksimal 1 unit.']);
            }

            $a->quantity = $after;
            $a->save();
            $t->update(['voided_at' => now(), 'voided_by' => $by->id, 'void_reason' => $reason]);

            return $t;
        });
    }
}
