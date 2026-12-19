/* Halaman login — interaksi form (SweetAlert2 dari CDN). Nama aplikasi dari config, jangan ditulis di sini. */
(function () {
  'use strict';

  var form = document.getElementById('login-form');
  if (!form) return;

  var loginInput = document.getElementById('login');
  var passwordInput = document.getElementById('password');
  var toggle = document.getElementById('password-toggle');
  var capsMessage = document.getElementById('caps-message');
  var submit = document.getElementById('login-submit');
  var submitLabel = submit.querySelector('.btn__label');
  var flash = document.getElementById('auth-flash');

  /* ---------- SweetAlert2 ---------- */

  var swalBase = {
    confirmButtonText: 'Tutup',
    confirmButtonColor: '#1B4332',
    heightAuto: false
  };

  function escapeHtml(text) {
    var el = document.createElement('div');
    el.textContent = text;
    return el.innerHTML;
  }

  /* messages: array teks. Satu pesan tampil sebagai kalimat, lebih dari satu sebagai daftar. */
  function showError(title, messages, onClose) {
    var options = Object.assign({}, swalBase, { icon: 'error', title: title });

    if (messages.length === 1) {
      options.text = messages[0];
    } else {
      options.html = '<ul class="swal-list">' + messages.map(function (message) {
        return '<li>' + escapeHtml(message) + '</li>';
      }).join('') + '</ul>';
    }

    if (!window.Swal) {
      /* Cadangan jika CDN SweetAlert2 gagal dimuat */
      window.alert(title + '\n' + messages.join('\n'));
      if (onClose) onClose();
      return;
    }

    window.Swal.fire(options).then(function () {
      if (onClose) onClose();
    });
  }

  function showSuccess(message) {
    if (!window.Swal) return;
    window.Swal.fire(Object.assign({}, swalBase, { icon: 'success', title: 'Berhasil', text: message }));
  }

  /* Pesan dari server (validasi / gagal login / status) */
  if (flash) {
    var errors = [];
    try {
      errors = JSON.parse(flash.dataset.errors || '[]');
    } catch (e) {
      errors = [];
    }

    if (errors.length) {
      showError('Gagal masuk', errors, function () {
        var target = loginInput.hasAttribute('aria-invalid') || !loginInput.value ? loginInput : passwordInput;
        target.focus();
      });
    } else if (flash.dataset.status) {
      showSuccess(flash.dataset.status);
    }
  }

  /* ---------- Kata sandi ---------- */

  toggle.addEventListener('click', function () {
    var show = passwordInput.type === 'password';
    passwordInput.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(show));
    toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    passwordInput.focus();
  });

  function checkCaps(event) {
    if (typeof event.getModifierState !== 'function') return;
    capsMessage.hidden = !event.getModifierState('CapsLock');
  }
  passwordInput.addEventListener('keydown', checkCaps);
  passwordInput.addEventListener('keyup', checkCaps);
  passwordInput.addEventListener('blur', function () {
    capsMessage.hidden = true;
  });

  /* Hapus tanda error begitu pengguna mulai mengetik ulang */
  [loginInput, passwordInput].forEach(function (input) {
    input.addEventListener('input', function () {
      input.removeAttribute('aria-invalid');
    });
  });

  /* ---------- Kirim form ---------- */

  form.addEventListener('submit', function (event) {
    if (submit.getAttribute('aria-busy') === 'true') {
      event.preventDefault();
      return;
    }

    loginInput.value = loginInput.value.trim();

    var problems = [];
    var firstInvalid = null;

    if (!loginInput.value) {
      problems.push('Username atau email belum diisi.');
      loginInput.setAttribute('aria-invalid', 'true');
      firstInvalid = loginInput;
    }
    if (!passwordInput.value) {
      problems.push('Kata sandi belum diisi.');
      passwordInput.setAttribute('aria-invalid', 'true');
      firstInvalid = firstInvalid || passwordInput;
    }

    if (problems.length) {
      event.preventDefault();
      showError('Data belum lengkap', problems, function () {
        firstInvalid.focus();
      });
      return;
    }

    submit.setAttribute('aria-busy', 'true');
    submitLabel.textContent = 'Memproses';
  });

  /* Tombol back browser memulihkan halaman dari cache: kembalikan tombol */
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      submit.removeAttribute('aria-busy');
      submitLabel.textContent = 'Masuk';
    }
  });
})();
