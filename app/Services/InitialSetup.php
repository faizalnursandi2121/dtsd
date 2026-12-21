<?php

namespace App\Services;

use App\Models\User;
use Database\Seeders\WiSd001Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitialSetup
{
    public function available(): bool
    {
        $state = DB::table('installation_state')->where('id', 1)->first();

        return $state !== null && $state->completed_at === null && ! User::query()->exists();
    }

    public function createAdmin(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $state = DB::table('installation_state')->where('id', 1)->lockForUpdate()->first();
            if ($state === null || $state->completed_at !== null || User::query()->exists()) {
                abort(404);
            }

            $path = storage_path('app/.setup_token');
            $token = is_file($path) ? trim((string) file_get_contents($path)) : '';
            if ($token === '' || ! hash_equals($token, $data['setup_code'])) {
                throw ValidationException::withMessages(['setup_code' => 'Kode setup tidak valid.']);
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'super_admin',
                'region_id' => null,
                'is_active' => true,
                'must_change_password' => false,
            ]);

            WiSd001Seeder::import($user->id);
            DB::table('installation_state')->where('id', 1)->update(['completed_at' => now()]);
        });

        // Status di database tetap menutup setup jika penghapusan file gagal.
        $path = storage_path('app/.setup_token');
        if (is_file($path)) {
            unlink($path);
        }
    }
}
