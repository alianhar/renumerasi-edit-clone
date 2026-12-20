<?php

namespace App\Http\Controllers\Remunerasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Remunerasi\SimpanAppSettingRequest;
use App\Models\AppSetting;
use App\Services\Remunerasi\AppSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppSettingController extends Controller
{
    public function __construct(private readonly AppSettingService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', AppSetting::class);

        return view('remunerasi.pengaturan', [
            'pageTitle' => 'Pengaturan Remunerasi',
            'setting' => $this->service->global(),
        ]);
    }

    public function update(SimpanAppSettingRequest $request, AppSetting $appSetting): JsonResponse
    {
        $setting = $this->service->ubah($appSetting, $request->validated());

        return $this->success('Pengaturan remunerasi berhasil disimpan.', [
            ...$setting->only([
                'pir',
                'p2_plafon_persen',
                'bkd_min_total_sks',
                'bkd_max_total_sks',
                'bkd_min_pendidikan_sks',
                'bkd_min_penelitian_sks',
                'bkd_min_pkm_sks',
                'bkd_min_penunjang_sks',
                'bkd_dm_min_dik_lit_sks',
            ]),
            'updated_at' => $setting->updated_at?->toJSON(),
        ]);
    }
}
