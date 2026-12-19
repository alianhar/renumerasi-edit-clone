/**
 * Header: menu profil, mode terang/gelap, panel shortcut, layar penuh, pencarian umum, dan pintasan keyboard.
 */
(function ($) {
  'use strict';

  function init() {
    var App = window.App || {};
    var profile = document.querySelector('[data-profile]');
    var toggleProfile = document.querySelector('[data-profile-toggle]');
    var searchRoot = document.querySelector('[data-search]');
    var searchForm = document.querySelector('[data-search-form]');
    var searchInput = document.querySelector('[data-search-input]');
    var searchResults = document.querySelector('[data-search-results]');
    var modalShortcut = document.getElementById('modal-shortcut');

    // ---------- Menu profil ----------
    function setProfileOpen(open) {
      if (!profile || !toggleProfile) {
        return;
      }
      profile.classList.toggle('is-open', open);
      toggleProfile.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function closeProfile() {
      setProfileOpen(false);
    }

    var mediaHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    var dibukaHover = false;

    if (profile && toggleProfile) {
      profile.addEventListener('mouseenter', function () {
        if (mediaHover.matches) {
          dibukaHover = true;
          setProfileOpen(true);
        }
      });
      profile.addEventListener('mouseleave', function () {
        if (mediaHover.matches) {
          dibukaHover = false;
          setProfileOpen(false);
        }
      });
      toggleProfile.addEventListener('click', function (event) {
        // Klik mouse saat menu sudah terbuka karena hover membiarkan menu tetap terbuka.
        if (dibukaHover && event.detail > 0) {
          return;
        }
        setProfileOpen(!profile.classList.contains('is-open'));
      });
    }

    document.addEventListener('click', function (event) {
      if (profile && !profile.contains(event.target)) {
        closeProfile();
      }
      if (searchRoot && !searchRoot.contains(event.target)) {
        tutupHasil();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && profile && profile.classList.contains('is-open')) {
        closeProfile();
        if (toggleProfile) {
          toggleProfile.focus();
        }
      }
    });

    // ---------- Mode terang / gelap ----------
    var themeButton = document.querySelector('[data-theme-toggle]');
    var themeLabel = document.querySelector('[data-theme-label]');

    function perbaruiTema() {
      if (!App.theme) {
        return;
      }
      var gelap = App.theme.isDark();
      if (themeButton) {
        themeButton.setAttribute('aria-label', gelap ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
      }
      if (themeLabel) {
        themeLabel.textContent = gelap ? 'Mode Terang' : 'Mode Gelap';
      }
    }

    if (themeButton && App.theme) {
      themeButton.addEventListener('click', function () {
        App.theme.toggle();
        perbaruiTema();
      });
    }

    document.addEventListener('app:theme-changed', perbaruiTema);
    perbaruiTema();

    // ---------- Panel shortcut ----------
    $(document).on('click', '[data-shortcut-open]', function () {
      closeProfile();
      if (modalShortcut && App.modal) {
        App.modal.open(modalShortcut, {
          title: 'Panel Shortcut',
          trigger: this
        });
      }
    });

    // ---------- Layar penuh ----------
    var fullscreenButton = document.querySelector('[data-fullscreen-toggle]');
    var fullscreenLabel = document.querySelector('[data-fullscreen-label]');

    function perbaruiLayarPenuh() {
      var penuh = Boolean(document.fullscreenElement);
      if (fullscreenLabel) {
        fullscreenLabel.textContent = penuh ? 'Keluar Layar Penuh' : 'Layar Penuh';
      }
      if (fullscreenButton) {
        fullscreenButton.setAttribute('aria-pressed', penuh ? 'true' : 'false');
        fullscreenButton.setAttribute('aria-label', penuh ? 'Keluar dari layar penuh' : 'Aktifkan layar penuh');
      }
    }

    function toggleLayarPenuh() {
      if (!document.fullscreenElement) {
        if (!document.documentElement.requestFullscreen) {
          if (App.notify) {
            App.notify.error('Layar penuh', 'Browser ini tidak mendukung mode layar penuh.');
          }
          return;
        }
        document.documentElement.requestFullscreen().catch(function () {
          if (App.notify) {
            App.notify.error('Layar penuh', 'Layar penuh tidak dapat diaktifkan.');
          }
        });
      } else if (document.exitFullscreen) {
        document.exitFullscreen().catch(function () {
          // Biarkan kondisi layar apa adanya bila browser menolak keluar.
        });
      }
    }

    if (fullscreenButton) {
      fullscreenButton.addEventListener('click', function () {
        closeProfile();
        toggleLayarPenuh();
      });
    }
    document.addEventListener('fullscreenchange', perbaruiLayarPenuh);
    perbaruiLayarPenuh();

    // ---------- Pencarian umum ----------
    function esc(value) {
      return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function tutupHasil() {
      if (searchResults) {
        searchResults.hidden = true;
      }
      if (searchInput) {
        searchInput.setAttribute('aria-expanded', 'false');
      }
    }

    function tampilkanStatus(teks) {
      if (!searchResults) {
        return;
      }
      searchResults.innerHTML = '<p class="app-search__status">' + esc(teks) + '</p>';
      searchResults.hidden = false;
      if (searchInput) {
        searchInput.setAttribute('aria-expanded', 'true');
      }
    }

    function tampilkanHasil(items, kata) {
      if (!searchResults) {
        return;
      }
      if (!items || !items.length) {
        tampilkanStatus('Tidak ada hasil untuk "' + kata + '". Coba kata lain.');
        return;
      }
      searchResults.innerHTML = items.map(function (item) {
        return '<a class="app-search__item" role="option" href="' + esc(item.url) + '">' +
          '<span class="app-search__item-head">' +
            '<span class="app-search__item-title">' + esc(item.judul) + '</span>' +
            '<span class="app-search__item-type">' + esc(item.jenis) + '</span>' +
          '</span>' +
          '<span class="app-search__item-desc">' + esc(item.keterangan) + '</span>' +
          '</a>';
      }).join('');
      searchResults.hidden = false;
      if (searchInput) {
        searchInput.setAttribute('aria-expanded', 'true');
      }
    }

    var timerCari = null;
    var nomorCari = 0;

    function cari(kata) {
      if (!searchRoot || !searchRoot.dataset.url || !App.ajax) {
        return;
      }
      var nomor = ++nomorCari;
      tampilkanStatus('Mencari "' + kata + '…"');
      App.ajax.send(searchRoot.dataset.url, 'GET', { q: kata }, { globalError: false })
        .done(function (response) {
          if (nomor !== nomorCari) {
            return;
          }
          tampilkanHasil(response.data || [], kata);
        })
        .fail(function () {
          if (nomor !== nomorCari) {
            return;
          }
          tampilkanStatus('Pencarian gagal. Periksa koneksi lalu coba lagi.');
        });
    }

    if (searchInput && searchForm && searchResults) {
      searchInput.addEventListener('input', function () {
        var kata = searchInput.value.trim();
        window.clearTimeout(timerCari);
        if (kata.length < 2) {
          nomorCari++;
          tutupHasil();
          return;
        }
        timerCari = window.setTimeout(function () {
          cari(kata);
        }, 250);
      });

      searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' && !searchResults.hidden) {
          var pertama = searchResults.querySelector('a.app-search__item');
          if (pertama) {
            event.preventDefault();
            pertama.focus();
          }
        } else if (event.key === 'Escape') {
          tutupHasil();
        }
      });

      searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var pertama = searchResults.querySelector('a.app-search__item');
        if (pertama && !searchResults.hidden) {
          window.location.href = pertama.getAttribute('href');
          return;
        }
        var kata = searchInput.value.trim();
        if (kata.length >= 2) {
          window.clearTimeout(timerCari);
          cari(kata);
        }
      });

      searchResults.addEventListener('keydown', function (event) {
        var tautan = Array.prototype.slice.call(searchResults.querySelectorAll('a.app-search__item'));
        var posisi = tautan.indexOf(document.activeElement);
        if (event.key === 'ArrowDown') {
          event.preventDefault();
          (tautan[posisi + 1] || tautan[0] || searchInput).focus();
        } else if (event.key === 'ArrowUp') {
          event.preventDefault();
          if (posisi <= 0) {
            searchInput.focus();
          } else {
            tautan[posisi - 1].focus();
          }
        } else if (event.key === 'Escape') {
          event.preventDefault();
          tutupHasil();
          searchInput.focus();
        }
      });
    }

    // ---------- Pintasan keyboard ----------
    document.addEventListener('keydown', function (event) {
      var kunci = (event.key || '').toLowerCase();
      if ((event.ctrlKey || event.metaKey) && kunci === 'k') {
        event.preventDefault();
        if (searchInput) {
          searchInput.focus();
          searchInput.select();
          if (searchInput.value.trim().length >= 2) {
            cari(searchInput.value.trim());
          }
        }
      } else if (event.altKey && kunci === 'm') {
        event.preventDefault();
        if (App.theme) {
          App.theme.toggle();
          perbaruiTema();
        }
      } else if (event.altKey && kunci === 'f') {
        event.preventDefault();
        toggleLayarPenuh();
      } else if (event.altKey && kunci === 'p') {
        event.preventDefault();
        if (modalShortcut && App.modal) {
          closeProfile();
          App.modal.open(modalShortcut, {
            title: 'Panel Shortcut',
            trigger: document.querySelector('[data-shortcut-open]') || toggleProfile || null
          });
        }
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window.jQuery);
