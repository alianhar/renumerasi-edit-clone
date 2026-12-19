/**
 * Halaman Target & Formula IKU: pilih IKU dari daftar kiri -> detail + kalkulator simulasi di kanan.
 * Detail diambil dari `iku.daftar.show`; simulasi memakai `iku.daftar.simulasi` (tidak menyimpan apa pun).
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-target-formula-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var panel = root.querySelector('[data-iku-panel]');
    var itemList = root.querySelector('[data-iku-list]');
    var searchInput = root.querySelector('[data-filter-iku]');
    var emptySearch = root.querySelector('[data-list-empty]');
    var jumlahPermintaan = 0;

    function esc(value) {
      return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function fill(template, id) {
      return template.replace('__ID__', encodeURIComponent(id));
    }

    function tombolUntuk(id) {
      if (!itemList) {
        return null;
      }
      var tombol = itemList.querySelectorAll('[data-iku-item]');
      for (var i = 0; i < tombol.length; i++) {
        if (tombol[i].dataset.id === id) {
          return tombol[i];
        }
      }
      return null;
    }

    // ---------- Filter daftar kiri ----------
    if (searchInput && itemList) {
      $(searchInput).on('input', function () {
        var kata = this.value.trim().toLowerCase();
        var semua = itemList.querySelectorAll('[data-iku-item]');
        var tampil = 0;
        Array.prototype.forEach.call(semua, function (tombol) {
          var cocok = kata === '' || tombol.textContent.toLowerCase().indexOf(kata) !== -1;
          tombol.hidden = !cocok;
          if (cocok) {
            tampil++;
          }
        });
        if (emptySearch) {
          emptySearch.hidden = semua.length === 0 || tampil > 0;
        }
      });
    }

    // ---------- Render detail (tanpa tombol aksi) ----------
    function daftar(items) {
      if (!items || !items.length) {
        return '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
      }
      return '<ul class="list-disc pl-5 flex flex-col gap-1 font-body text-body-md text-on-surface">' +
        items.map(function (item) {
          return '<li>' + esc(item) + '</li>';
        }).join('') + '</ul>';
    }

    function blokTeks(teks) {
      return teks
        ? '<p class="font-body text-body-md text-on-surface whitespace-pre-line">' + esc(teks) + '</p>'
        : '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
    }

    // Formula sudah dibersihkan di server (Service IKU) sebelum dikirim ke halaman.
    function blokFormula(html) {
      return html
        ? '<div class="ds-formula-html font-body text-body-md text-on-surface">' + html + '</div>'
        : '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
    }

    function badgeKelompok(nama) {
      return '<span class="ds-badge ds-badge-primary ds-badge-kelompok">' + esc(nama || '-') + '</span>';
    }

    function badgeInfo(label, nilai) {
      return '<span class="ds-badge ds-badge-neutral">' + esc(label) + ': ' + esc(nilai || '-') + '</span>';
    }

    function daftarPic(pic) {
      pic = pic || {};
      var tingkat = [[1, 'PIC 1'], [2, 'PIC 2'], [3, 'PIC 3']];
      var adaIsi = false;
      var baris = tingkat.map(function (item) {
        var nama = Array.isArray(pic[item[0]]) ? pic[item[0]] : [];
        if (nama.length) {
          adaIsi = true;
        }
        return '<p class="font-body text-body-md text-on-surface">' +
          '<span class="font-label text-label-md text-on-surface-variant">' + item[1] + ': </span>' +
          (nama.length ? nama.map(esc).join(', ') : '<span class="text-on-surface-variant">Belum diisi</span>') +
          '</p>';
      }).join('');
      if (!adaIsi) {
        return '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
      }
      return '<div class="flex flex-col gap-1">' + baris + '</div>';
    }

    function renderDetail(d) {
      var html = '';

      html += '<div class="flex flex-col gap-2">' +
        '<span class="font-mono text-mono-md text-primary font-semibold">' + esc(d.kode_iku) + '</span>' +
        '<h2 class="font-headline text-headline-md text-on-surface">' + esc(d.indikator) + '</h2>' +
        '</div>';

      html += '<div class="flex flex-wrap items-center gap-2">' +
        badgeKelompok(d.kelompok) +
        badgeInfo('Satuan', d.satuan) +
        badgeInfo('Periode', d.periode_label) +
        '</div>';

      html += '<section class="p-4 rounded-lg border border-outline-variant bg-surface-container-low flex flex-col gap-2">' +
        '<h3 class="font-title text-title-lg text-on-surface">SASARAN / INDIKATOR INDUK KONKIN</h3>' +
        blokTeks(d.sasaran) +
        '</section>';

      html += '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
        '<div class="p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-2">' +
          '<h3 class="font-title text-title-lg text-on-surface">Target Akhir</h3>' +
          '<p class="font-body text-body-md text-on-surface-variant">Belum diisi</p>' +
        '</div>' +
        '<div class="p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-2">' +
          '<h3 class="font-title text-title-lg text-on-surface">PIC</h3>' +
          daftarPic(d.pic) +
        '</div>' +
        '</div>';

      html += '<section class="flex flex-col gap-3">' +
        '<h3 class="font-title text-title-lg text-on-surface">FORMULA & SUMBER DATA</h3>' +
        '<div class="p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-2">' +
          '<span class="font-label text-label-md text-on-surface-variant">Formula perhitungan</span>' +
          blokFormula(d.formula_perhitungan) +
          (d.catatan_rumus
            ? '<p class="px-4 py-3 rounded-md bg-warning-container text-on-warning-container font-body text-body-md">' + esc(d.catatan_rumus) + '</p>'
            : '') +
        '</div>' +
        '<div class="p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-3">' +
          '<div class="flex flex-col gap-1">' +
            '<span class="font-label text-label-md text-on-surface-variant">Sumber data</span>' +
            daftar(d.sumber_sistem) +
          '</div>' +
          '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md text-on-surface-variant">Unit verifikator</span>' +
              daftar(d.verifikator) +
            '</div>' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md text-on-surface-variant">Dokumen bukti</span>' +
              daftar(d.dokumen_bukti) +
            '</div>' +
          '</div>' +
        '</div>' +
        '</section>';

      return html;
    }

    function renderKalkulator(d) {
      var targetSaatIni = App.format.nilai(d.target, d.satuan);
      return '<section class="ds-card p-5 sm:p-6 flex flex-col gap-4 mt-5">' +
        '<div class="flex flex-col gap-1">' +
          '<h3 class="font-title text-title-lg text-on-surface">Kalkulator Simulasi Capaian</h3>' +
          '<p class="font-body text-body-md text-on-surface-variant">Hitung perkiraan capaian tanpa menyimpan data. Rumus: ' + esc(d.rumus_capaian) + '</p>' +
        '</div>' +
        '<form novalidate data-form-simulasi class="flex flex-col gap-4">' +
          '<p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>' +
          '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">' +
            '<div class="flex flex-col gap-1.5">' +
              '<label for="simulasi-realisasi" class="font-label text-label-lg text-on-surface">Realisasi</label>' +
              '<input id="simulasi-realisasi" name="realisasi" type="text" inputmode="decimal" autocomplete="off" data-numeric' +
                ' placeholder="Contoh: 85 atau 3,5" class="ds-input tabular-nums" aria-describedby="simulasi-realisasi-helper simulasi-realisasi-error">' +
              '<p id="simulasi-realisasi-helper" class="font-body text-body-sm text-on-surface-variant">Angka pencapaian yang ingin dihitung.</p>' +
              '<p id="simulasi-realisasi-error" class="font-body text-body-sm text-error font-medium" data-error-for="realisasi" hidden></p>' +
            '</div>' +
            '<div class="flex flex-col gap-1.5">' +
              '<label for="simulasi-target" class="font-label text-label-lg text-on-surface">Target untuk simulasi (opsional)</label>' +
              '<input id="simulasi-target" name="target_simulasi" type="text" inputmode="decimal" autocomplete="off" data-numeric' +
                ' placeholder="Kosongkan untuk memakai target IKU" class="ds-input tabular-nums" aria-describedby="simulasi-target-helper simulasi-target-error">' +
              '<p id="simulasi-target-helper" class="font-body text-body-sm text-on-surface-variant">Kosongkan untuk memakai target IKU saat ini (' + esc(targetSaatIni) + ').</p>' +
              '<p id="simulasi-target-error" class="font-body text-body-sm text-error font-medium" data-error-for="target_simulasi" hidden></p>' +
            '</div>' +
          '</div>' +
          '<div data-hasil hidden aria-live="polite" class="rounded-xl border border-primary bg-primary-container p-5 flex flex-col gap-3">' +
            '<span class="font-label text-label-md text-on-primary-container">Hasil simulasi (tidak disimpan)</span>' +
            '<span class="font-headline text-display-lg-mobile text-on-primary-container tabular-nums" data-hasil-angka>–</span>' +
            '<div class="h-3 rounded-full bg-surface-container-lowest overflow-hidden" aria-hidden="true">' +
              '<div class="h-3 rounded-full bg-primary" data-hasil-bar></div>' +
            '</div>' +
            '<p class="font-body text-body-md text-on-primary-container" data-hasil-teks></p>' +
            '<p class="hidden font-body text-body-md text-on-warning-container bg-warning-container rounded-md px-3 py-2" data-hasil-catatan></p>' +
          '</div>' +
          '<div class="flex justify-end">' +
            '<button type="submit" class="inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-on-primary-container disabled:opacity-60 disabled:cursor-wait">' +
              '<span data-button-label>Hitung Capaian</span>' +
            '</button>' +
          '</div>' +
        '</form>' +
        '</section>';
    }

    function tampilHasil(form, data) {
      var box = form.querySelector('[data-hasil]');
      var satuan = form.dataset.satuan || '';
      var capaian = data.capaian;

      box.hidden = false;
      box.querySelector('[data-hasil-angka]').textContent = capaian === null ? 'Belum dapat dihitung' : App.format.persen(capaian);
      box.querySelector('[data-hasil-bar]').style.width = capaian === null ? '0%' : Math.min(100, Math.max(0, capaian)) + '%';

      var teks = 'Realisasi ' + App.format.nilai(data.realisasi, satuan) + ' dibandingkan target ' +
        App.format.nilai(data.target, satuan) + (data.target_dari_skenario ? ' (target simulasi). ' : '. ') + data.rumus + '.';
      if (capaian === null) {
        teks += ' Capaian belum dapat dihitung karena target kosong atau nol (atau realisasi nol pada IKU "semakin kecil semakin baik").';
      } else if (capaian > 100) {
        teks += ' Capaian melampaui target.';
      }
      box.querySelector('[data-hasil-teks]').textContent = teks;

      var catatan = box.querySelector('[data-hasil-catatan]');
      catatan.textContent = data.catatan_rumus || '';
      catatan.classList.toggle('hidden', !data.catatan_rumus);
    }

    function muatDetail(id, tombol) {
      var token = ++jumlahPermintaan;

      if (tombol) {
        if (itemList) {
          Array.prototype.forEach.call(itemList.querySelectorAll('[data-iku-item]'), function (item) {
            item.setAttribute('aria-pressed', item === tombol ? 'true' : 'false');
          });
        }
      }

      panel.innerHTML = '<div class="ds-card p-6 flex flex-col items-center justify-center gap-2 min-h-[24rem]" role="status">' +
        '<p class="font-body text-body-md text-on-surface-variant">Memuat detail IKU…</p></div>';

      $.ajax({ url: fill(urls.urlShow, id), method: 'GET', dataType: 'json', globalError: false })
        .done(function (response) {
          if (token !== jumlahPermintaan) {
            return;
          }
          var d = response.data;
          panel.innerHTML = '<div class="flex flex-col">' +
            '<section class="ds-card p-5 sm:p-6 flex flex-col gap-6">' + renderDetail(d) + '</section>' +
            renderKalkulator(d) +
            '</div>';

          if (App.formula) {
            App.formula.render(panel);
          }

          var form = panel.querySelector('[data-form-simulasi]');
          if (form) {
            form.dataset.id = d.id;
            form.dataset.satuan = d.satuan || '';
          }
        })
        .fail(function (xhr) {
          if (token !== jumlahPermintaan) {
            return;
          }
          panel.innerHTML = '<div class="ds-card p-6 flex flex-col items-center justify-center text-center gap-3 min-h-[24rem]">' +
            '<p class="font-body text-body-md text-on-surface" role="alert">' +
              esc(App.ajax.messageFrom(xhr, 'Detail IKU gagal dimuat.')) +
            '</p>' +
            '<button type="button" data-action="retry" data-id="' + esc(id) + '"' +
              ' class="inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">' +
              '<span>Coba lagi</span>' +
            '</button>' +
            '</div>';
        });
    }

    $(root).on('click', '[data-iku-item]', function () {
      muatDetail(this.dataset.id, this);
    });

    $(panel).on('click', '[data-action="retry"]', function () {
      var id = this.dataset.id;
      muatDetail(id, tombolUntuk(id));
    });

    // Rapikan angka saat kolom ditinggalkan, sama seperti form IKU.
    $(panel).on('blur', '[data-numeric]', function () {
      var baku = App.format.parseInput(this.value);
      if (baku !== '' && !isNaN(Number(baku))) {
        this.value = App.format.fromRaw(baku);
      }
    });

    $(panel).on('input', '[data-form-simulasi] [data-numeric]', function () {
      var box = this.form.querySelector('[data-hasil]');
      if (box) {
        box.hidden = true;
      }
    });

    // Saat halaman dibuka, tampilkan otomatis detail IKU paling atas di daftar.
    if (itemList) {
      var ikuPertama = itemList.querySelector('[data-iku-item]');
      if (ikuPertama) {
        muatDetail(ikuPertama.dataset.id, ikuPertama);
      }
    }

    $(panel).on('submit', '[data-form-simulasi]', function (event) {
      event.preventDefault();
      var form = this;
      var id = form.dataset.id;
      if (!id) {
        return;
      }

      var realisasi = App.format.parseInput(form.elements.realisasi.value);
      var target = App.format.parseInput(form.elements.target_simulasi.value);

      App.form.clearErrors(form);
      if (realisasi === '') {
        App.form.showErrors(form, { realisasi: ['Isi angka realisasi yang ingin dihitung.'] });
        return;
      }

      var tombol = form.querySelector('[type="submit"]');
      var label = tombol && tombol.querySelector('[data-button-label]');
      var labelAwal = label ? label.textContent : '';
      if (tombol) {
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');
      }
      if (label) {
        label.textContent = 'Menghitung…';
      }

      App.ajax.send(fill(urls.urlSimulasi, id), 'POST', {
        realisasi: realisasi,
        target: target || null
      })
        .done(function (response) {
          tampilHasil(form, response.data);
        })
        .fail(function (xhr) {
          if (xhr.status === 422) {
            var galat = (xhr.responseJSON && xhr.responseJSON.errors) || {};
            if (galat.target) {
              galat.target_simulasi = galat.target;
              delete galat.target;
            }
            App.form.showErrors(form, galat);
          }
        })
        .always(function () {
          if (tombol) {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');
          }
          if (label) {
            label.textContent = labelAwal;
          }
        });
    });
  });
})(window.jQuery);
