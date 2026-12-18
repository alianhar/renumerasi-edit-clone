<?php

namespace App\Http\Requests\Auth;

use App\Enums\AksiAudit;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Batas percobaan GAGAL per username/email sebelum dikunci sementara (60 detik). */
    private const MAKS_PERCOBAAN = 5;

    /**
     * Pengguna tamu boleh mencoba masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi kredensial masuk.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Username atau email belum diisi.',
            'login.string' => 'Username atau email tidak valid.',
            'login.max' => 'Username atau email maksimal 255 karakter.',
            'password.required' => 'Kata sandi belum diisi.',
            'password.string' => 'Kata sandi tidak valid.',
            'remember.boolean' => 'Pilihan ingat saya tidak valid.',
        ];
    }

    /**
     * Coba masuk dengan username atau email. Hanya percobaan gagal yang dihitung;
     * hitungan dihapus saat berhasil.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $login = $this->loginValue();
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! Auth::attempt([$field => $login, 'password' => $this->input('password')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            $this->catatGagal($field, $login);

            throw ValidationException::withMessages([
                'login' => 'Username/email atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAKS_PERCOBAAN)) {
            return;
        }

        $detik = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$detik} detik.",
        ]);
    }

    /**
     * Kunci pembatasan per username/email (tanpa alamat IP, sesuai keputusan tim).
     */
    public function throttleKey(): string
    {
        return 'login|'.Str::transliterate(Str::lower($this->loginValue()));
    }

    /**
     * Audit login gagal tanpa menyimpan isian mentah: pengguna kadang mengetik kata sandi di kolom
     * username. Simpan user_id bila akunnya ada, dan isian yang disamarkan (3 huruf pertama).
     */
    private function catatGagal(string $field, string $login): void
    {
        $userId = User::query()->where($field, $login)->value('id');

        app(AuditLogger::class)->catat(
            AksiAudit::LoginGagal,
            sesudah: ['login' => Str::mask($login, '*', 3)],
            userId: $userId,
        );
    }

    private function loginValue(): string
    {
        return trim((string) $this->input('login'));
    }
}
