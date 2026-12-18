/**
 * App.notify — notifikasi & konfirmasi seragam (SweetAlert2 dari CDN, window.Swal).
 * Selalu teks, tidak pernah HTML dari data (pakai titleText/text) — SECURITY.md §4.
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});
  var base = { heightAuto: false, returnFocus: true, confirmButtonText: 'Tutup' };

  /** Toast sukses di pojok kanan atas, 6 detik, bisa ditutup. */
  function success(message) {
    return window.Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      titleText: message,
      showConfirmButton: false,
      showCloseButton: true,
      closeButtonAriaLabel: 'Tutup pemberitahuan',
      timer: 6000,
      timerProgressBar: true
    });
  }

  /** Pesan galat. messages: string atau array string (lebih dari satu tampil sebagai daftar). */
  function error(title, messages) {
    var list = (Array.isArray(messages) ? messages : [messages]).filter(Boolean);
    var options = Object.assign({}, base, { icon: 'error', titleText: title });

    if (list.length === 1) {
      options.text = list[0];
    } else if (list.length > 1) {
      var ul = document.createElement('ul');
      ul.className = 'ds-swal-list';
      list.forEach(function (message) {
        var li = document.createElement('li');
        li.textContent = message;
        ul.appendChild(li);
      });
      options.html = ul; // elemen DOM yang diisi textContent: aman.
    }

    return window.Swal.fire(options);
  }

  /** Konfirmasi hapus dua langkah. Promise<boolean>: true bila memilih "Ya, hapus". */
  function confirmDelete(namaData) {
    return window.Swal.fire(Object.assign({}, base, {
      icon: 'warning',
      titleText: 'Hapus ' + namaData + '?',
      text: 'Data yang dihapus tidak tampil lagi di daftar.',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      focusCancel: true,
      customClass: { popup: 'ds-swal-danger' }
    })).then(function (result) {
      return result.isConfirmed;
    });
  }

  /** Konfirmasi membuang isian form yang belum disimpan. Promise<boolean>. */
  function confirmDiscard() {
    return window.Swal.fire(Object.assign({}, base, {
      icon: 'question',
      titleText: 'Batalkan perubahan?',
      text: 'Isian yang belum disimpan akan hilang.',
      showCancelButton: true,
      confirmButtonText: 'Ya, batalkan',
      cancelButtonText: 'Lanjut mengisi',
      reverseButtons: true,
      focusCancel: true
    })).then(function (result) {
      return result.isConfirmed;
    });
  }

  App.notify = { success: success, error: error, confirmDelete: confirmDelete, confirmDiscard: confirmDiscard };
})();
