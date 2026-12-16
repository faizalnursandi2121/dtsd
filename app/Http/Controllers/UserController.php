<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PasswordResetRequest;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Kelola User. Rute dibatasi middleware role:super_admin. */
class UserController extends Controller
{
    private function tempPassword(): string
    {
        return Str::random(8).random_int(10, 99);
    }

    private function rules(Request $r, ?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', Rule::in(['super_admin', 'admin'])],
            'region_id' => [$r->input('role') === 'admin' ? 'required' : 'nullable', Rule::exists('regions', 'id')],
            'location_ids' => [$r->input('role') === 'admin' ? 'required' : 'nullable', 'array', ...($r->input('role') === 'admin' ? ['min:1'] : [])],
            'location_ids.*' => ['integer', Rule::exists('locations', 'id')->where('is_active', true)],
        ];
    }

    private const MESSAGES = [
        'location_ids.required' => 'Pilih minimal satu lokasi untuk Admin.',
        'location_ids.min' => 'Pilih minimal satu lokasi untuk Admin.',
        'location_ids.*.exists' => 'Lokasi yang dipilih tidak valid.',
    ];

    /** Semua lokasi yang dipilih harus berada di wilayah yang dipilih. Super Admin tidak memakai lokasi. */
    private function validated(Request $r, ?int $id = null): array
    {
        $data = $r->validate($this->rules($r, $id), self::MESSAGES, ['location_ids' => 'Lokasi', 'region_id' => 'Wilayah']);
        if ($data['role'] === 'super_admin') {
            $data['region_id'] = null;
            $data['location_ids'] = [];
        } else {
            $ids = array_values(array_unique(array_map('intval', $data['location_ids'])));
            if (Location::whereIn('id', $ids)->where('region_id', $data['region_id'])->count() !== count($ids)) {
                abort(back()->withErrors(['location_ids' => 'Semua lokasi harus berada di wilayah yang dipilih.'])->withInput());
            }
            $data['location_ids'] = $ids;
        }

        return $data;
    }

    private function otherActiveSuperAdmins(User $except): int
    {
        return User::where('role', 'super_admin')->where('is_active', true)->where('id', '!=', $except->id)->count();
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $users = User::with('region', 'locations:id,name')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('role')->orderBy('region_id')->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', [
            'users' => $users, 'q' => $q,
            'regions' => Region::orderBy('name')->pluck('name', 'id')->all(),
            // Daftar lokasi per wilayah untuk pilihan di form (id berupa teks agar cocok dengan checkbox).
            'locMap' => Location::where('is_active', true)->orderBy('name')->get(['id', 'name', 'region_id'])
                ->groupBy('region_id')->map(fn ($g) => $g->map(fn ($l) => ['id' => (string) $l->id, 'name' => $l->name])->values())->all(),
            'requests' => PasswordResetRequest::with('user.region')->where('status', 'menunggu')->oldest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $locationIds = $data['location_ids'];
        unset($data['location_ids']);
        $pass = $this->tempPassword();
        $user = User::create($data + ['password' => $pass, 'is_active' => true, 'must_change_password' => true]);
        $user->locations()->sync($locationIds);
        ActivityLog::record('tambah', 'User', $user->id, "Menambah user: {$user->name} ({$user->email})", $user->region_id);

        return back()->with('success', 'User berhasil ditambahkan.')
            ->with('temp_password', ['email' => $user->email, 'password' => $pass]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user->id);
        $locationIds = $data['location_ids'];
        unset($data['location_ids']);
        if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah peran akun Anda sendiri.']);
        }
        if ($user->isSuperAdmin() && $data['role'] !== 'super_admin' && $user->is_active && $this->otherActiveSuperAdmins($user) === 0) {
            return back()->withErrors(['role' => 'Harus tersisa minimal satu Super Admin aktif.']);
        }
        $old = $user->only(['name', 'email', 'role', 'region_id']) + ['lokasi' => $user->locations()->pluck('locations.name')->all()];
        $user->update($data);
        $user->locations()->sync($locationIds);
        ActivityLog::record('ubah', 'User', $user->id, "Mengubah user: {$user->name}", $user->region_id, $old, $user->only(['name', 'email', 'role', 'region_id']) + ['lokasi' => $user->locations()->pluck('locations.name')->all()]);

        return back()->with('success', 'User berhasil diperbarui. Asset yang dikelola tetap tercatat atas nama user ini.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->is_active) {
            if ($user->id === $request->user()->id) {
                return back()->withErrors(['status' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
            }
            if ($user->isSuperAdmin() && $this->otherActiveSuperAdmins($user) === 0) {
                return back()->withErrors(['status' => 'Harus tersisa minimal satu Super Admin aktif.']);
            }
        }
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        ActivityLog::record('ubah', 'User', $user->id, ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." user: {$user->name}", $user->region_id);

        return back()->with('success', 'User berhasil '.($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    /** Hapus permanen hanya untuk user yang belum punya riwayat data; selain itu gunakan Nonaktifkan. */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }
        if ($user->isSuperAdmin() && $user->is_active && $this->otherActiveSuperAdmins($user) === 0) {
            return back()->withErrors(['status' => 'Harus tersisa minimal satu Super Admin aktif.']);
        }
        $used = DB::table('assets')->where('manager_id', $user->id)->exists()
            || DB::table('stock_transactions')->where(fn ($q) => $q->where('manager_id', $user->id)->orWhere('created_by', $user->id)->orWhere('voided_by', $user->id))->exists()
            || DB::table('work_instructions')->where('created_by', $user->id)->exists()
            || DB::table('checklists')->where('user_id', $user->id)->exists()
            || (\Illuminate\Support\Facades\Schema::hasTable('surveys') && DB::table('surveys')->where('uploaded_by', $user->id)->exists())
            || DB::table('password_reset_requests')->where('handled_by', $user->id)->exists();
        if ($used) {
            return back()->withErrors(['status' => "User {$user->name} sudah memiliki riwayat data (asset, transaksi, WI, atau checklist) sehingga tidak bisa dihapus. Gunakan Nonaktifkan agar tidak bisa login tetapi riwayat tetap utuh."]);
        }
        $name = $user->name; $email = $user->email; $id = $user->id; $region = $user->region_id;
        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_requests')->where('user_id', $user->id)->delete();
            DB::table('activity_logs')->where('user_id', $user->id)->update(['user_id' => null]);
            $user->delete();
        });
        ActivityLog::record('hapus', 'User', $id, "Menghapus user: {$name} ({$email})", $region);

        return back()->with('success', "User {$name} berhasil dihapus.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $pass = $this->tempPassword();
        $user->update(['password' => $pass, 'must_change_password' => true]);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        PasswordResetRequest::where('user_id', $user->id)->where('status', 'menunggu')
            ->update(['status' => 'selesai', 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        ActivityLog::record('ubah', 'User', $user->id, "Reset password user: {$user->name}", $user->region_id);

        return back()->with('success', 'Password berhasil direset. Berikan password sementara di bawah ini kepada user.')
            ->with('temp_password', ['email' => $user->email, 'password' => $pass]);
    }

    public function rejectRequest(Request $request, PasswordResetRequest $resetRequest)
    {
        abort_unless($resetRequest->status === 'menunggu', 404);
        $resetRequest->update(['status' => 'ditolak', 'handled_by' => $request->user()->id, 'handled_at' => now()]);

        return back()->with('success', 'Permintaan reset password ditolak.');
    }
}
