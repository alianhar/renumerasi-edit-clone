<?php

namespace App\Providers;

use App\Models\User;
use App\Services\PengaturanService;
use App\Services\TahunAnggaranAktif;
use App\View\Composers\LayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TahunAnggaranAktif::class);
        $this->app->scoped(PengaturanService::class);
    }

    /**
     * Bootstrap any application services. Dilarang menjalankan query di sini.
     */
    public function boot(): void
    {
        // N+1 ketahuan saat pengembangan (ENGINEERING.md §6).
        Model::preventLazyLoading(! app()->isProduction());

        // Akses halaman admin. Sementara hanya super_admin; menambah role cukup di sini.
        Gate::define('admin', fn (User $user): bool => $user->isSuperAdmin());

        // Pembatasan percobaan login ada di App\Http\Requests\Auth\LoginRequest.

        View::composer(['layouts.template', 'layouts.sidebar', 'layouts.header', 'auth.index'], LayoutComposer::class);
    }
}
