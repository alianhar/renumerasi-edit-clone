<?php

if (! function_exists('asset_v')) {
    /**
     * URL aset di public/ dengan penanda versi (?v=waktu ubah berkas) agar browser
     * mengambil versi baru setelah berkas JS/CSS custom diubah.
     * Contoh: <script src="{{ asset_v('js/master/satuan.js') }}"></script>
     */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
