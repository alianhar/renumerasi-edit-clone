/**
 * Tema terang/gelap: diterapkan lebih awal di <head> agar tidak berkedip.
 * Preferensi disimpan di localStorage kunci "app-theme".
 */
(function () {
  'use strict';

  var KEY = 'app-theme';

  function baca() {
    try {
      return window.localStorage.getItem(KEY);
    } catch (e) {
      return null;
    }
  }

  function simpan(mode) {
    try {
      window.localStorage.setItem(KEY, mode);
    } catch (e) {
      // Penyimpanan lokal tidak tersedia; tema tetap berlaku untuk halaman ini.
    }
  }

  function terapkan(gelap) {
    document.documentElement.classList.toggle('dark', gelap);
    document.documentElement.style.colorScheme = gelap ? 'dark' : 'light';
  }

  terapkan(baca() === 'dark');

  window.App = window.App || {};
  window.App.theme = {
    isDark: function () {
      return document.documentElement.classList.contains('dark');
    },
    set: function (gelap) {
      gelap = Boolean(gelap);
      terapkan(gelap);
      simpan(gelap ? 'dark' : 'light');
      document.dispatchEvent(new CustomEvent('app:theme-changed', { detail: { dark: gelap } }));
    },
    toggle: function () {
      this.set(!this.isDark());
      return this.isDark();
    }
  };
})();
