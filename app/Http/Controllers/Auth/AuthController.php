<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login & logout. Validasi, pembatasan percobaan, dan pengecekan kredensial ada di LoginRequest.
 * Pencatatan audit difokuskan pada aksi perubahan data (CREATE/UPDATE/DELETE) agar log tidak membengkak.
 */
class AuthController extends Controller
{
    /**
     * Tampilkan halaman masuk.
     */
    public function create(): View
    {
        return view('auth.index');
    }

    /**
     * Proses percobaan masuk dengan username atau email.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Keluarkan pengguna dari sesi aktif.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
