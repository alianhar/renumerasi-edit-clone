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

    // ---------- Render detail (desain kartu spesifikasi + trajektori + kalkulator) ----------
    function blokTeks(teks) {
      return teks
        ? '<p class="font-body text-body-md text-on-surface whitespace-pre-line">' + esc(teks) + '</p>'
        : '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
    }

    function badgeKelompok(nama) {
      return '<span class="ds-badge ds-badge-success ds-badge-kelompok">' + esc(nama || '-') + '</span>';
    }

    function namaPic(pic) {
      pic = pic || {};
      var nama = [];
      [1, 2, 3].forEach(function (level) {
        (Array.isArray(pic[level]) ? pic[level] : []).forEach(function (item) {
          if (nama.indexOf(item) === -1) {
            nama.push(item);
          }
        });
      });
      return nama;
    }

    function renderDetail(d) {
      var pic = namaPic(d.pic);
      var catatanVerifikasi = d.catatan_verifikasi || d.catatan;

      return '<section class="ds-card p-5 sm:p-6 flex flex-col gap-4">' +
        '<div class="flex flex-wrap items-center gap-2 sm:gap-3">' +
          '<span class="font-mono text-mono-md text-primary font-bold">' + esc(d.kode_iku) + '</span>' +
          badgeKelompok(d.kelompok) +
          '<span class="tf-chip">Satuan: ' + esc(d.satuan || '-') + '</span>' +
        '</div>' +
        '<div class="flex flex-col gap-1">' +
          '<h2 class="font-headline text-headline-md text-on-surface">' + esc(d.indikator) + '</h2>' +
          '<p class="font-body text-body-md text-on-surface-variant">' +
            'Sasaran KONKIN: ' + esc(d.sasaran || '-') + ' &middot; PIC: ' + esc(pic.length ? pic.join(' / ') : 'Belum diisi') +
          '</p>' +
        '</div>' +
        '<div class="tf-formula-box">' +
          '<h3 class="font-title text-title-md font-bold uppercase tracking-wide text-on-surface">RUMUS / FORMULA PERHITUNGAN BAKU</h3>' +
          '<div class="tf-formula-content ds-formula-html">' + (d.formula_perhitungan || 'Belum diisi.') + '</div>' +
          (d.catatan_rumus
            ? '<p class="px-4 py-3 rounded-md bg-warning-container text-on-warning-container font-body text-body-md">' + esc(d.catatan_rumus) + '</p>'
            : '') +
          '<div class="tf-formula-columns">' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md font-bold uppercase tracking-wide text-on-surface-variant">PEMBILANG (NUMERATOR)</span>' +
              blokTeks(d.deskripsi_pembilang) +
            '</div>' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md font-bold uppercase tracking-wide text-on-surface-variant">PENYEBUT (DENOMINATOR)</span>' +
              blokTeks(d.deskripsi_penyebut) +
            '</div>' +
          '</div>' +
          '<div class="pt-3 border-t border-outline-variant">' +
            '<p class="font-body text-body-md text-on-surface-variant">' +
              '<span class="font-label text-label-md font-semibold text-on-surface">Catatan Verifikasi:</span> ' +
              esc(catatanVerifikasi || 'Belum diisi.') +
            '</p>' +
          '</div>' +
        '</div>' +
      '</section>';
    }

    function lebarBar(nilai, maks) {
      if (nilai === null || nilai === undefined || nilai === '' || !maks || maks <= 0) {
        return 0;
      }
      var angka = Number(nilai);
      if (isNaN(angka) || angka <= 0) {
        return 0;
      }
      return Math.max(0, Math.min(100, Math.round(angka / maks * 100)));
    }

    function renderTrajectory(d) {
      var daftar = Array.isArray(d.trajectory) ? d.trajectory : [];
      var tahunList = daftar.map(function (item) {
        return Number(item.tahun);
      }).filter(function (tahun) {
        return !isNaN(tahun);
      });
      var awal = tahunList.length ? Math.min.apply(null, tahunList) : 2026;
      var akhir = tahunList.length ? Math.max.apply(null, tahunList) : 2029;
      var baselineTahun = d.tahun_baseline || (awal - 1);
      var maks = 0;

      daftar.forEach(function (item) {
        [item.target, item.realisasi].forEach(function (nilai) {
          var angka = Number(nilai);
          if (nilai !== null && nilai !== undefined && nilai !== '' && !isNaN(angka) && angka > maks) {
            maks = angka;
          }
        });
      });

      var cards = daftar.map(function (item) {
        var aktif = !!item.aktif;
        var targetTeks = App.format.nilai(item.target, d.satuan);
        var realisasiTeks = App.format.nilai(item.realisasi, d.satuan);

        return '<article class="tf-year-card' + (aktif ? ' tf-year-card--active' : '') + '">' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
            '<h4 class="font-title text-title-md text-on-surface">Tahun ' + esc(item.tahun) + '</h4>' +
            (aktif ? '<span class="ds-badge ds-badge-success">AKTIF</span>' : '') +
          '</div>' +
          '<div class="grid grid-cols-2 gap-3">' +
            '<div class="flex flex-col gap-0.5">' +
              '<span class="font-label text-label-md text-on-surface-variant">Target</span>' +
              '<span class="font-title text-title-lg font-bold text-on-surface tabular-nums" data-trajectory-target>' + esc(targetTeks) + '</span>' +
            '</div>' +
            '<div class="flex flex-col gap-0.5">' +
              '<span class="font-label text-label-md text-on-surface-variant">Realisasi</span>' +
              '<span class="font-title text-title-lg font-bold text-on-surface tabular-nums" data-trajectory-realization>' + esc(realisasiTeks) + '</span>' +
            '</div>' +
          '</div>' +
          '<div class="flex flex-col gap-1.5" aria-hidden="true">' +
            '<div class="tf-progress"><div class="tf-progress__bar" style="width:' + lebarBar(item.target, maks) + '%"></div></div>' +
            '<div class="tf-progress"><div class="tf-progress__bar tf-progress__bar--real" style="width:' + lebarBar(item.realisasi, maks) + '%"></div></div>' +
          '</div>' +
        '</article>';
      }).join('');

      if (!cards) {
        cards = '<p class="font-body text-body-md text-on-surface-variant">Belum ada data target tahunan untuk IKU ini.</p>';
      }

      return '<section class="ds-card p-5 sm:p-6 flex flex-col gap-4">' +
        '<div class="flex flex-wrap items-baseline justify-between gap-2">' +
          '<h3 class="font-title text-title-lg text-on-surface">Trayektori Baseline &amp; Target Renstra (' + esc(baselineTahun + '–' + akhir) + ')</h3>' +
          '<p class="font-mono text-mono-md text-on-surface"><span class="text-on-surface-variant">Baseline ' + esc(baselineTahun) + ':</span> <strong>' + esc(App.format.nilai(d.baseline, d.satuan)) + '</strong></p>' +
        '</div>' +
        '<div class="tf-years">' + cards + '</div>' +
      '</section>';
    }

    function renderKalkulator(d) {
      var targetSaatIni = App.format.nilai(d.target, d.satuan);
      return '<section class="ds-card p-5 sm:p-6 flex flex-col gap-4">' +
        '<div class="flex flex-col gap-1">' +
          '<h3 class="font-title text-title-lg text-on-surface">Kalkulator Simulasi &amp; Interpretasi (' + esc(d.tahun || '') + ')</h3>' +
          '<p class="font-body text-body-md text-on-surface-variant">Masukkan angka realisasi dan target untuk menghitung capaian otomatis sesuai formula IKU <span class="font-mono text-on-surface">' + esc(d.kode_iku) + '</span>. Angka hanya simulasi dan tidak disimpan.</p>' +
        '</div>' +
        '<form novalidate data-form-simulasi class="flex flex-col gap-4">' +
          '<p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>' +
          '<div class="tf-calc-grid">' +
            '<div class="tf-calc-fields">' +
              '<div class="flex flex-col gap-1.5">' +
                '<label for="simulasi-realisasi" class="font-label text-label-lg text-on-surface">Realisasi</label>' +
                '<input id="simulasi-realisasi" name="realisasi" type="text" inputmode="decimal" autocomplete="off" data-numeric' +
                  ' placeholder="Contoh: 120" class="ds-input tabular-nums" aria-describedby="simulasi-realisasi-helper simulasi-realisasi-error">' +
                '<p id="simulasi-realisasi-helper" class="font-body text-body-sm text-on-surface-variant">Angka pencapaian yang ingin dihitung' + (d.satuan ? ' (satuan: ' + esc(d.satuan) + ')' : '') + '.</p>' +
                '<p id="simulasi-realisasi-error" class="font-body text-body-sm text-error font-medium" data-error-for="realisasi" hidden></p>' +
              '</div>' +
              '<div class="flex flex-col gap-1.5">' +
                '<label for="simulasi-target" class="font-label text-label-lg text-on-surface">Target simulasi (opsional)</label>' +
                '<input id="simulasi-target" name="target_simulasi" type="text" inputmode="decimal" autocomplete="off" data-numeric' +
                  ' placeholder="Contoh: 180" class="ds-input tabular-nums" aria-describedby="simulasi-target-helper simulasi-target-error">' +
                '<p id="simulasi-target-helper" class="font-body text-body-sm text-on-surface-variant">Kosongkan untuk memakai target saat ini (' + esc(targetSaatIni) + ').</p>' +
                '<p id="simulasi-target-error" class="font-body text-body-sm text-error font-medium" data-error-for="target_simulasi" hidden></p>' +
              '</div>' +
            '</div>' +
            '<div class="tf-calc-result">' +
              '<span class="font-label text-label-md font-bold uppercase tracking-wide text-on-surface-variant">HASIL HITUNG</span>' +
              '<div class="flex flex-wrap items-center justify-between gap-3">' +
                '<span class="font-headline text-headline-md text-on-surface tabular-nums" data-hasil-angka>–</span>' +
                '<button type="submit" class="inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-on-primary-container disabled:opacity-60 disabled:cursor-wait">' +
                  '<span data-button-label>Hitung Capaian</span>' +
                '</button>' +
              '</div>' +
              '<div class="flex flex-col gap-2" data-hasil hidden aria-live="polite">' +
                '<div class="h-2 rounded-full bg-surface-container-lowest overflow-hidden" aria-hidden="true">' +
                  '<div class="h-2 rounded-full bg-primary" data-hasil-bar></div>' +
                '</div>' +
                '<p class="font-body text-body-sm text-on-surface-variant" data-hasil-teks></p>' +
                '<p class="hidden font-body text-body-sm text-on-warning-container bg-warning-container rounded-md px-3 py-2" data-hasil-catatan></p>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</form>' +
      '</section>';
    }

    function tampilHasil(form, data) {
      var box = form.querySelector('[data-hasil]');
      var angka = form.querySelector('[data-hasil-angka]');
      var satuan = form.dataset.satuan || '';
      var capaian = data.capaian;

      box.hidden = false;
      angka.textContent = capaian === null ? 'Belum dapat dihitung' : App.format.persen(capaian);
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
          panel.innerHTML = '<div class="flex flex-col gap-5">' +
            renderDetail(d) +
            renderTrajectory(d) +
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
      var angka = this.form.querySelector('[data-hasil-angka]');
      if (angka) {
        angka.textContent = '–';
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
