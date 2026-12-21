<?php

namespace App\Http\Controllers;

use App\Services\InitialSetup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class InitialSetupController extends Controller
{
    public function show(InitialSetup $setup)
    {
        abort_unless($setup->available(), 404);

        return view('auth.setup');
    }

    public function store(Request $request, InitialSetup $setup)
    {
        abort_unless($setup->available(), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            'setup_code' => ['required', 'string', 'size:64'],
        ]);

        $setup->createAdmin($data);

        return redirect()->route('login')->with('success', 'Akun Super Admin berhasil dibuat. Silakan masuk.');
    }
}
