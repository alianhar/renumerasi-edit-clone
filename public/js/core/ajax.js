/**
 * App.ajax — pengaturan jQuery AJAX bersama: CSRF, JSON, galat umum.
 * Galat 422 (validasi), 409 (bentrok), 404 ditangani pemanggil (lihat App.form).
 * Lewati penanganan global dengan opsi { globalError: false } pada $.ajax.
 *
 * jQuery 4: jangan pakai API yang sudah dihapus ($.trim, $.isArray, $.type, $.isFunction, $.now, dsb.).
 */
(function ($) {
  'use strict';

  var App = (window.App = window.App || {});
  var meta = document.querySelector('meta[name="csrf-token"]');

  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': meta ? meta.getAttribute('content') : '',
      'X-Requested-With': 'XMLHttpRequest',
      Accept: 'application/json'
    }
  });

  /** Pesan dari respons kontrak {success, message, data, errors}. */
  function messageFrom(xhr, fallback) {
    return (xhr && xhr.responseJSON && xhr.responseJSON.message) || fallback || 'Terjadi kesalahan. Silakan coba lagi.';
  }

  /** $.ajax dengan body JSON (POST/PUT/DELETE) agar Laravel membaca semua method dengan cara sama. */
  function send(url, method, payload, options) {
    return $.ajax(Object.assign({
      url: url,
      method: method,
      contentType: 'application/json',
      dataType: 'json',
      data: method === 'GET' ? (payload || {}) : JSON.stringify(payload || {})
    }, options || {}));
  }

  $(document).on('ajaxError', function (event, xhr, settings) {
    if (settings.globalError === false || xhr.statusText === 'abort') {
      return;
    }

    if (xhr.status === 401 || xhr.status === 419) {
      App.notify.error('Sesi berakhir', 'Silakan masuk kembali untuk melanjutkan.').then(function () {
        window.location.reload();
      });
    } else if (xhr.status === 403) {
      App.notify.error('Akses ditolak', messageFrom(xhr, 'Anda tidak memiliki akses untuk tindakan ini.'));
    } else if (xhr.status === 0) {
      App.notify.error('Koneksi terputus', 'Periksa koneksi internet Anda lalu coba lagi.');
    } else if (xhr.status >= 500) {
      App.notify.error('Terjadi kesalahan', messageFrom(xhr, 'Sistem sedang mengalami kendala. Silakan coba lagi.'));
    }
  });

  App.ajax = { send: send, messageFrom: messageFrom };
})(window.jQuery);
