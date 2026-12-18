<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'NIP atau username belum diisi.',
            'password.required' => 'Kata sandi belum diisi.',
        ]);

        // Pencocokan akun belum dihubungkan: project ini belum punya tabel pegawai
        // (kolom NIP/username). Setelah tabelnya ada, ganti blok di bawah dengan
        // Auth::attempt([...kolom NIP/username..., 'password' => ...], $request->boolean('remember'))
        // lalu $request->session()->regenerate() dan redirect ke dashboard.
        return back()
            ->withInput($request->only('login', 'remember'))
            ->withErrors(['login' => 'Login belum dihubungkan ke data pegawai.']);
    }
}
