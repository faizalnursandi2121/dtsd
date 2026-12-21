<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->update($data);
        ActivityLog::record('ubah', 'Profil', $user->id, 'Mengubah data profil');

        return back()->with('success', 'Profil berhasil disimpan.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers(), 'different:current_password'],
        ]);
        $user->update(['password' => $data['password'], 'must_change_password' => false]);
        $request->session()->regenerate();
        ActivityLog::record('ubah', 'Profil', $user->id, 'Mengganti password');

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
