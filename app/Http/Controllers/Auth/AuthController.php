<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login & logout. Validasi, pembatasan percobaan, dan pengecekan kredensial ada di LoginRequest.
 */
class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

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
        $this->audit->catat(AksiAudit::Login, userId: Auth::id());

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Keluarkan pengguna dari sesi aktif.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->audit->catat(AksiAudit::Logout);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
