/**
 * Halaman Daftar IKU: tabel (DataTables), filter, modal detail, hapus, dan salin dari tahun lain.
 * Tambah/ubah memakai halaman form terpisah (public/js/iku/iku-form.js).
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-iku-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var terkunci = urls.terkunci === '1';
    var fill = function (template, id) {
      return template.replace('__ID__', encodeURIComponent(id));
    };

    function badgeKelompok(nama) {
      return '<span class="ds-badge ds-badge-primary ds-badge-kelompok">' + esc(nama || '-') + '</span>';
    }

    function badgeInfo(label, nilai) {
      return '<span class="ds-badge ds-badge-neutral">' + esc(label) + ': ' + esc(nilai || '-') + '</span>';
    }

    var list = App.table.create('#tabel-iku', {
      url: urls.urlData,
      order: [[1, 'asc']],
      // Detail dibuka lewat panel samping; matikan child row Responsive agar tidak ada tombol segitiga di kiri baris.
      responsive: { details: false },
      columns: [
        {
          data: null,
          orderable: false,
          searchable: false,
          responsivePriority: 1,
          className: 'ds-num whitespace-nowrap',
          render: function (data, type, row, meta) {
            if (type !== 'display') {
              return '';
            }
            var mulai = meta.settings && meta.settings._iDisplayStart ? meta.settings._iDisplayStart : 0;
            return mulai + meta.row + 1;
          }
        },
        { data: 'kode_iku', responsivePriority: 1, className: 'font-mono whitespace-nowrap', render: App.table.text },
        {
          data: 'kelompok',
          responsivePriority: 4,
          render: function (nilai, type) {
            return type === 'display' ? badgeKelompok(nilai) : (nilai || '');
          }
        },
        { data: 'sasaran', responsivePriority: 3, render: App.table.text },
        { data: 'deskripsi', responsivePriority: 2, render: App.table.text },
        { data: 'satuan', responsivePriority: 5, render: App.table.text },
        // Kolom status disembunyikan agar filter status tetap berfungsi.
        { data: 'status', visible: false }
      ]
    });

    // Filter kolom (di sisi klien): 2 = Kelompok, 6 = Status (kolom status disembunyikan).
    function filterKolom(selectId, kolom) {
      $('#' + selectId).on('change', function () {
        var nilai = this.value;
        var pola = nilai === '' ? '' : '^' + nilai.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$';
        list.table.column(kolom).search(pola, true, false).draw();
      });
    }
    filterKolom('filter-kelompok', 2);
    filterKolom('filter-status', 6);

    // ---------- Detail ----------
    var modalDetail = document.getElementById('modal-detail');
    var bodyDetail = modalDetail.querySelector('[data-detail-body]');
    var linkUbah = modalDetail.querySelector('[data-detail-edit]');
    var linkUnit = modalDetail.querySelector('[data-detail-unit]');
    var btnRealisasiDetail = modalDetail.querySelector('[data-detail-realisasi]');
    var btnHapusDetail = modalDetail.querySelector('[data-detail-delete]');
    var detailTrigger = null;

    function daftarBadge(items) {
      if (!items || !items.length) {
        return '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
      }
      return '<div class="flex flex-wrap items-center gap-2">' +
        items.map(function (item) {
          return '<span class="ds-badge ds-badge-neutral">' + esc(item) + '</span>';
        }).join('') + '</div>';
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

      // Judul: kode IKU di atas, indikator sasaran program sebagai judul utama.
      html += '<div class="flex flex-col gap-2">' +
        '<span class="font-mono text-mono-md text-primary font-semibold">' + esc(d.kode_iku) + '</span>' +
        '<h3 class="font-headline text-headline-md text-on-surface">' + esc(d.indikator) + '</h3>' +
        '</div>';

      // Ringkasan badge: kelompok indikator, satuan, periode.
      html += '<div class="flex flex-wrap items-center gap-2">' +
        badgeKelompok(d.kelompok) +
        badgeInfo('Satuan', d.satuan) +
        badgeInfo('Periode', d.periode_label) +
        '</div>';

      // Kotak sasaran / indikator induk KONKIN.
      html += '<section class="p-4 rounded-lg border border-outline-variant bg-surface-container-low flex flex-col gap-2">' +
        '<h3 class="font-title text-title-lg text-on-surface">SASARAN / INDIKATOR INDUK KONKIN</h3>' +
        blokTeks(d.sasaran) +
        '</section>';

      // Target akhir (sementara belum ada isian) dan PIC.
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

      // Formula & sumber data.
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
            daftarBadge(d.sumber_sistem) +
          '</div>' +
          '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md text-on-surface-variant">Unit verifikator</span>' +
              daftarBadge(d.verifikator) +
            '</div>' +
            '<div class="flex flex-col gap-1">' +
              '<span class="font-label text-label-md text-on-surface-variant">Dokumen bukti</span>' +
              daftarBadge(d.dokumen_bukti) +
            '</div>' +
          '</div>' +
        '</div>' +
        '</section>';

      return html;
    }

    function bukaDetail(id, trigger) {
      detailTrigger = trigger || null;
      bodyDetail.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat detail…</p>';
      linkUbah.hidden = true;
      btnRealisasiDetail.hidden = true;
      btnHapusDetail.hidden = true;
      App.modal.open(modalDetail, { title: 'Detail IKU', trigger: trigger });

      $.ajax({ url: fill(urls.urlShow, id), method: 'GET', dataType: 'json', globalError: false })
        .done(function (response) {
          var d = response.data;
          bodyDetail.innerHTML = renderDetail(d);
          if (App.formula) {
            App.formula.render(bodyDetail);
          }
          linkUnit.href = fill(urls.urlUnit, d.id);
          btnRealisasiDetail.dataset.id = d.id;
          btnRealisasiDetail.hidden = false;
          if (!terkunci) {
            linkUbah.href = fill(urls.urlEdit, d.id);
            linkUbah.hidden = false;
            btnHapusDetail.dataset.id = d.id;
            btnHapusDetail.hidden = false;
          }
        })
        .fail(function (xhr) {
          bodyDetail.innerHTML = '<p class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert">' +
            esc(App.ajax.messageFrom(xhr, 'Detail IKU gagal dimuat.')) + '</p>';
        });
    }

    $(root).on('click', '[data-action="view"]', function () {
      bukaDetail(this.dataset.id, this);
    });

    // Klik baris membuka detail dari samping; tombol/tautan di dalam baris tetap menjalankan aksinya.
    $(root).on('click', '#tabel-iku tbody tr', function (event) {
      if (event.target.closest('a, button, input, select, textarea, td.dtr-control, .ds-row-actions, [data-action]')) {
        return;
      }
      var row = list.table.row(this).data();
      if (!row || !row.id) {
        return;
      }
      this.setAttribute('tabindex', '-1');
      bukaDetail(row.id, this);
    });

    // ---------- Realisasi & simulasi ----------
    var modalR = document.getElementById('modal-realisasi');
    var formR = modalR.querySelector('[data-form-realisasi]');
    var hasil = modalR.querySelector('[data-hasil]');
    var idR = null;
    var satuanR = '';
    var elR = function (nama) {
      return modalR.querySelector('[data-r="' + nama + '"]');
    };

    function tampilHasil(d) {
      var capaian = d.capaian;
      hasil.hidden = false;
      hasil.querySelector('[data-hasil-angka]').textContent = capaian === null ? 'Belum dapat dihitung' : App.format.persen(capaian);
      hasil.querySelector('[data-hasil-bar]').style.width = capaian === null ? '0%' : Math.min(100, Math.max(0, capaian)) + '%';

      var teks = 'Realisasi ' + App.format.nilai(d.realisasi, satuanR) + ' dibandingkan target ' + App.format.nilai(d.target, satuanR) +
        (d.target_dari_skenario ? ' (target simulasi). ' : '. ') + d.rumus + '.';
      if (capaian === null) {
        teks += ' Capaian belum dapat dihitung karena target kosong atau nol (atau realisasi nol pada IKU "semakin kecil semakin baik").';
      } else if (capaian > 100) {
        teks += ' Capaian melampaui target.';
      }
      hasil.querySelector('[data-hasil-teks]').textContent = teks;

      var catatan = hasil.querySelector('[data-hasil-catatan]');
      catatan.textContent = d.catatan_rumus || '';
      catatan.classList.toggle('hidden', !d.catatan_rumus);
    }

    function bukaRealisasi(id, trigger) {
      idR = id;
      App.form.reset(formR);
      hasil.hidden = true;
      elR('kode').textContent = '';
      elR('indikator').textContent = 'Memuat…';
      App.modal.open(modalR, { title: terkunci ? 'Simulasi Capaian' : 'Realisasi dan Simulasi', trigger: trigger });

      $.ajax({ url: fill(urls.urlShow, idR), method: 'GET', dataType: 'json', data: { ringkas: 1 }, globalError: false })
        .done(function (response) {
          var d = response.data;
          satuanR = d.satuan;
          elR('kode').textContent = d.kode_iku;
          elR('indikator').textContent = d.indikator;
          elR('target').textContent = App.format.nilai(d.target, d.satuan);
          elR('tersimpan').textContent = App.format.nilai(d.realisasi, d.satuan);
          elR('rumus').textContent = d.rumus_capaian;
          elR('catatan-rumus').textContent = d.catatan_rumus || '';
          elR('catatan-rumus').classList.toggle('hidden', !d.catatan_rumus);
          var kotakFormula = elR('formula');
          if (d.formula_perhitungan) {
            kotakFormula.innerHTML = d.formula_perhitungan;
            if (App.formula) {
              App.formula.render(kotakFormula);
            }
          } else {
            kotakFormula.textContent = 'Belum diisi.';
          }
          formR.elements.updated_at.value = d.updated_at;
          formR.elements.realisasi.value = App.format.fromRaw(d.realisasi);
          formR.elements.catatan.value = d.catatan || '';
          App.modal.markClean(modalR);
        })
        .fail(function (xhr) {
          elR('indikator').textContent = App.ajax.messageFrom(xhr, 'Data IKU gagal dimuat.');
        });
    }

    $(root).on('click', '[data-action="realisasi"], [data-action="simulasi"]', function () {
      bukaRealisasi(this.dataset.id, this);
    });

    $(modalDetail).on('click', '[data-detail-realisasi]', function () {
      var id = this.dataset.id;
      App.modal.close(modalDetail, { force: true }).then(function () {
        bukaRealisasi(id, detailTrigger);
      });
    });

    // Hitung capaian (simulasi): tidak menyimpan apa pun.
    $(modalR).on('click', '[data-action="hitung"]', function () {
      var tombol = this;
      var realisasi = App.format.parseInput(formR.elements.realisasi.value);

      App.form.clearErrors(formR);
      if (realisasi === '') {
        App.form.showErrors(formR, { realisasi: ['Isi angka realisasi yang ingin dihitung.'] });
        return;
      }

      tombol.disabled = true;
      App.ajax.send(fill(urls.urlSimulasi, idR), 'POST', {
        realisasi: realisasi,
        target: App.format.parseInput(formR.elements.target_simulasi.value) || null
      })
        .done(function (response) {
          tampilHasil(response.data);
        })
        .fail(function (xhr) {
          if (xhr.status === 422) {
            var galat = xhr.responseJSON.errors || {};
            if (galat.target) {
              galat.target_simulasi = galat.target;
              delete galat.target;
            }
            App.form.showErrors(formR, galat);
          }
        })
        .always(function () {
          tombol.disabled = false;
        });
    });

    // Simpan realisasi.
    $(formR).on('submit', function (event) {
      event.preventDefault();
      App.form.submit(formR, { url: fill(urls.urlRealisasi, idR), method: 'PUT' })
        .then(function (response) {
          return App.modal.close(modalR, { force: true }).then(function () {
            App.notify.success(response.message);
            list.reload();
          });
        })
        .catch(function (xhr) {
          // Data sudah diubah orang lain: tutup dan muat ulang daftar.
          if (xhr && (xhr.status === 409 || xhr.status === 404)) {
            App.modal.close(modalR, { force: true });
            list.reload();
          }
        });
    });

    // ---------- Hapus ----------
    function hapusIku(id, setelahHapus) {
      var row = list.find(id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('IKU "' + row.kode_iku + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        App.ajax.send(fill(urls.urlItem, row.id), 'DELETE')
          .done(function (response) {
            if (setelahHapus) {
              setelahHapus();
            }
            App.notify.success(response.message);
            list.reload();
          })
          .fail(function (xhr) {
            if (xhr.status === 422 || xhr.status === 404) {
              App.notify.error('Tidak dapat dihapus', App.ajax.messageFrom(xhr));
              list.reload();
            }
          });
      });
    }

    $(root).on('click', '[data-action="delete"]', function () {
      hapusIku(this.dataset.id);
    });

    $(modalDetail).on('click', '[data-detail-delete]', function () {
      hapusIku(this.dataset.id, function () {
        App.modal.close(modalDetail, { force: true });
      });
    });

    // ---------- Salin dari tahun lain ----------
    var modalSalin = document.getElementById('modal-salin');
    if (modalSalin) {
      var formSalin = modalSalin.querySelector('[data-form-salin]');

      $(root).on('click', '[data-action="salin"]', function () {
        App.form.reset(formSalin);
        App.modal.open(modalSalin, { trigger: this });
      });

      $(formSalin).on('submit', function (event) {
        event.preventDefault();
        App.form.submit(formSalin, { url: urls.urlSalin, method: 'POST' }).then(function (response) {
          return App.modal.close(modalSalin, { force: true }).then(function () {
            App.notify.success(response.message);
            list.reload();
          });
        });
      });
    }
  });
})(window.jQuery);
