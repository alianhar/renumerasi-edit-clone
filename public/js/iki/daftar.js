/**
 * Halaman Daftar IKI (tata letak prototipe AI Studio):
 * - Tab Dosen / Tendik + filter pill klaster + 4 kartu KPI
 * - Tabel 6 kolom + aksi menampilkan klaster mandiri & Sub IKI secara langsung
 * - Modal Detail IKI + Modal Simulator 2 kolom dengan slider, preset cepat, dan kalkulasi backend (SkorIki)
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-iki-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var aktorAktif = urls.aktorAktif || 'dosen';
    var klasterAktif = '';
    var fill = function (template, id) {
      return template.replace('__ID__', encodeURIComponent(id));
    };

    function renderChips(items, kelasBadge) {
      if (!items || !items.length) {
        return '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
      }
      return '<div class="flex flex-wrap gap-1.5">' + items.map(function (item) {
        return '<span class="ds-badge ' + kelasBadge + '">' + esc(item) + '</span>';
      }).join('') + '</div>';
    }

    function perbaruiKpiDanPills(stats) {
      if (!stats) {
        return;
      }
      var elPlafon = root.querySelector('[data-kpi-plafon]');
      var elPlafonKet = root.querySelector('[data-kpi-plafon-ket]');
      var elKlaster = root.querySelector('[data-kpi-klaster]');
      var elLayanan = root.querySelector('[data-kpi-layanan]');
      var elIku = root.querySelector('[data-kpi-iku]');
      var elSistem = root.querySelector('[data-kpi-sistem]');
      var elSistemTotal = root.querySelector('[data-kpi-sistem-total]');
      var elFooterBobot = root.querySelector('[data-footer-total-bobot]');
      var pillsWrap = root.querySelector('[data-klaster-pills]');

      var plafonTeks = App.format.angka(stats.plafon_bobot, 0) + '%';
      if (elPlafon) {
        elPlafon.textContent = plafonTeks;
      }
      if (elPlafonKet) {
        elPlafonKet.textContent = App.format.angka(stats.bobot_skp || 0, 0) + '% SKP + ' +
          App.format.angka(stats.bobot_insentif || 0, 0) + '% Insentif';
      }
      if (elFooterBobot) {
        elFooterBobot.textContent = plafonTeks;
      }
      if (elKlaster) {
        elKlaster.textContent = stats.jumlah_klaster + ' / ' + stats.jumlah_komponen;
      }
      if (elLayanan) {
        elLayanan.textContent = App.format.angka(stats.bobot_layanan || 0, 0) + '%';
      }
      if (elIku) {
        elIku.textContent = String(stats.jumlah_iku);
      }
      if (elSistem) {
        elSistem.textContent = (stats.sistem_ringkas && stats.sistem_ringkas.length)
          ? stats.sistem_ringkas.join(' · ')
          : 'Belum diisi';
      }
      if (elSistemTotal) {
        elSistemTotal.textContent = stats.jumlah_sistem + ' sistem sumber bukti';
      }
      if (pillsWrap) {
        var html = '<button type="button" data-pill-klaster="" aria-pressed="' + (klasterAktif === '' ? 'true' : 'false') + '" ' +
          'class="min-h-11 px-3.5 rounded-lg border font-label text-label-md ' +
          (klasterAktif === '' ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low') +
          '">Semua Klaster (' + esc(stats.jumlah_klaster) + ')</button>';

        (stats.klaster_pills || []).forEach(function (pill) {
          var aktif = klasterAktif === pill.kode;
          html += '<button type="button" data-pill-klaster="' + esc(pill.kode) + '" aria-pressed="' + (aktif ? 'true' : 'false') + '" ' +
            'class="min-h-11 px-3.5 rounded-lg border font-label text-label-md ' +
            (aktif ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low') +
            '">' + esc(pill.label) + '</button>';
        });
        pillsWrap.innerHTML = html;
      }
    }

    var list = App.table.create('#tabel-iki', {
      url: urls.urlData,
      params: function () {
        return { aktor: aktorAktif };
      },
      order: [[0, 'asc']],
      columns: [
        {
          data: 'kode',
          responsivePriority: 1,
          className: 'min-w-[12rem]',
          render: function (kode, type, row) {
            var kodeTampil = row.kode_tampil || kode || '';
            if (type !== 'display') {
              return (row.klaster_kode || '') + ' ' + kodeTampil + ' ' + (kode || '') + ' ' + (row.nama || '') + ' ' + (row.klaster_nama || '');
            }
            var subInfo = row.is_sub
              ? '<span class="block font-body text-body-sm text-on-surface-variant mt-0.5">Klaster ' + esc(row.klaster_kode_tampil || row.klaster_kode) + ': ' + esc(row.klaster_nama) + '</span>'
              : '';
            return '<div class="flex items-start gap-3">' +
              '<span class="min-w-[3.5rem] px-2 py-1.5 rounded-lg bg-primary-container text-on-primary-container font-mono text-mono-sm font-semibold text-center shrink-0">' + esc(kodeTampil) + '</span>' +
              '<div class="min-w-0">' +
              '<span class="block font-title text-title-md text-on-surface leading-snug">' + esc(row.nama) + '</span>' + subInfo +
              '</div></div>';
          }
        },
        {
          data: 'sifat_komponen',
          responsivePriority: 3,
          render: function (val, type) {
            if (type !== 'display') {
              return val || '';
            }
            return val
              ? '<span class="ds-badge ds-badge-primary whitespace-nowrap">' + esc(val) + '</span>'
              : '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
          }
        },
        {
          data: 'kriteria',
          responsivePriority: 4,
          className: 'min-w-[14rem] max-w-[24rem]',
          render: function (val, type) {
            if (type !== 'display') {
              return val || '';
            }
            return '<p class="font-body text-body-sm text-on-surface leading-relaxed">' + esc(val || 'Belum diisi.') + '</p>';
          }
        },
        {
          data: 'kode_iku',
          responsivePriority: 5,
          render: function (items, type, row) {
            var daftar = Array.isArray(items) ? items : [];
            var ringkas = row.kode_iku_ringkas || '';
            if (type !== 'display') {
              return (daftar.join(' ') + ' ' + ringkas).trim();
            }
            var teks = ringkas || daftar.join(', ');
            if (!teks) {
              return '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
            }
            var judul = daftar.length ? daftar.join(', ') : teks;
            return '<span class="ds-badge ds-badge-neutral font-mono" title="' + esc(judul) + '">' + esc(teks) + '</span>';
          }
        },
        {
          data: 'sistem_bukti',
          responsivePriority: 7,
          render: function (items, type) {
            if (type !== 'display') {
              return (items || []).join(' ');
            }
            return renderChips(items, 'ds-badge-success');
          }
        },
        {
          data: 'bobot',
          responsivePriority: 2,
          className: 'ds-num whitespace-nowrap text-right',
          render: function (v, type, row) {
            if (type !== 'display') {
              return Number(v || 0);
            }
            var ket = row.is_sub
              ? 'Sub dari ' + App.format.angka(row.klaster_bobot, 0) + '%'
              : 'Klaster ' + App.format.angka(row.klaster_bobot, 0) + '%';
            return '<span class="block font-headline text-title-lg text-on-surface tabular-nums">' + esc(App.format.angka(v, 2)) + '%</span>' +
              '<span class="block font-body text-body-sm text-on-surface-variant">' + esc(ket) + '</span>';
          }
        },
        {
          data: 'iki_id',
          responsivePriority: 3,
          orderable: false,
          searchable: false,
          render: function (ikiId, type, row) {
            var base = App.table.actions(ikiId, ['view', 'edit', 'delete'], { edit: fill(urls.urlEdit, ikiId) });
            if (row.mendukung_sub !== true) {
              return base;
            }
            var subHref = esc(fill(urls.urlSub, ikiId));
            var subLabel = row.is_sub ? 'Kelola Sub' : 'Sub IKI';
            var subBtn = '<a class="ds-row-action" href="' + subHref + '"><span>' + subLabel + '</span></a>';
            return base.replace('</div>', subBtn + '</div>');
          }
        }
      ]
    });

    function muatUlangAktor() {
      klasterAktif = '';
      list.table.column(0).search('', true, false);
      list.reload().done(function (response) {
        if (response && response.meta && response.meta.stats) {
          perbaruiKpiDanPills(response.meta.stats);
        }
      });
    }

    // Ganti tab IKI Dosen / IKI Tendik
    $(root).on('click', '[data-tab-aktor]', function () {
      var targetAktor = this.dataset.tabAktor;
      if (targetAktor === aktorAktif) {
        return;
      }
      aktorAktif = targetAktor;
      root.querySelectorAll('[data-tab-aktor]').forEach(function (btn) {
        var aktif = btn.dataset.tabAktor === aktorAktif;
        btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
        btn.classList.toggle('bg-primary', aktif);
        btn.classList.toggle('text-on-primary', aktif);
        btn.classList.toggle('text-on-surface', !aktif);
        btn.classList.toggle('hover:bg-surface-container', !aktif);
      });
      muatUlangAktor();
    });

    // Klik pill filter klaster
    $(root).on('click', '[data-pill-klaster]', function () {
      klasterAktif = this.dataset.pillKlaster || '';
      root.querySelectorAll('[data-pill-klaster]').forEach(function (btn) {
        var aktif = (btn.dataset.pillKlaster || '') === klasterAktif;
        btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        btn.classList.toggle('border-primary', aktif);
        btn.classList.toggle('bg-primary', aktif);
        btn.classList.toggle('text-on-primary', aktif);
        btn.classList.toggle('border-outline-variant', !aktif);
        btn.classList.toggle('bg-surface-container-lowest', !aktif);
        btn.classList.toggle('text-on-surface', !aktif);
      });
      var pola = klasterAktif === '' ? '' : '^' + klasterAktif.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\b';
      list.table.column(0).search(pola, true, false).draw();
    });

    // ---------- Detail Modal ----------
    var modalDetail = document.getElementById('modal-detail-iki');
    var bodyDetail = modalDetail.querySelector('[data-detail-body]');
    var linkSub = modalDetail.querySelector('[data-detail-sub]');
    var linkEdit = modalDetail.querySelector('[data-detail-edit]');

    function renderDaftar(items) {
      if (!items || !items.length) {
        return '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
      }
      return '<ul class="list-disc pl-5 flex flex-col gap-1 font-body text-body-md text-on-surface">' +
        items.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>';
    }

    function renderTiers(tiers) {
      if (!tiers || !tiers.length) {
        return '';
      }
      return '<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">' + tiers.map(function (t) {
        return '<div class="p-3 rounded-md bg-surface-container-low border border-outline-variant">' +
          '<span class="block font-label text-label-md text-on-surface">' + esc(t.label) + '</span>' +
          '<span class="font-mono text-body-sm text-primary tabular-nums">Skor: ' + esc(App.format.persen(t.skor)) + '</span></div>';
      }).join('') + '</div>';
    }

    function renderDetail(d) {
      var html = '<div class="flex flex-col gap-2">' +
        '<div class="flex flex-wrap items-center gap-2">' +
        '<span class="font-mono text-mono-md text-primary">' + esc(d.kode_tampil || d.kode) + '</span>' +
        '<span class="ds-badge ds-badge-primary">' + esc(d.aktor_label) + '</span>' +
        '<span class="ds-badge ds-badge-success">Bobot ' + esc(App.format.persen(d.bobot)) + '</span>' +
        (d.sifat_komponen ? '<span class="ds-badge ds-badge-neutral">' + esc(d.sifat_komponen) + '</span>' : '') +
        '</div>' +
        '<h3 class="font-headline text-headline-md text-on-surface">' + esc(d.klaster) + '</h3></div>';

      if (d.sub_iki && d.sub_iki.length) {
        html += '<section class="flex flex-col gap-3"><h4 class="font-title text-title-lg text-on-surface">Sub IKI (' + d.sub_iki.length + ' komponen)</h4>';
        d.sub_iki.forEach(function (sub) {
          html += '<div class="p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-2.5">' +
            '<div class="flex flex-wrap items-center justify-between gap-2">' +
            '<div class="flex flex-wrap items-center gap-2">' +
            '<span class="font-mono text-mono-md text-primary">' + esc(sub.kode) + '</span>' +
            '<span class="font-title text-title-md text-on-surface">' + esc(sub.klaster) + '</span>' +
            (sub.sifat_komponen ? '<span class="ds-badge ds-badge-neutral">' + esc(sub.sifat_komponen) + '</span>' : '') +
            '</div>' +
            '<span class="ds-badge ds-badge-success tabular-nums">' + esc(App.format.persen(sub.bobot)) + '</span></div>' +
            '<p class="font-body text-body-md text-on-surface whitespace-pre-line">' + esc(sub.kriteria) + '</p>' +
            renderTiers(sub.pengukuran) +
            (sub.sistem_bukti && sub.sistem_bukti.length
              ? '<p class="font-body text-body-sm text-on-surface-variant"><strong>Sistem bukti:</strong> ' + esc(sub.sistem_bukti.join(', ')) + '</p>'
              : '') +
            '</div>';
        });
        html += '</section>';
      } else {
        html += '<section class="flex flex-col gap-2"><h4 class="font-title text-title-lg text-on-surface">Kriteria Penilaian</h4>' +
          '<p class="font-body text-body-md text-on-surface whitespace-pre-line">' + esc(d.kriteria || 'Belum diisi.') + '</p></section>';
        if (d.pengukuran && d.pengukuran.length) {
          html += '<section class="flex flex-col gap-2"><h4 class="font-title text-title-lg text-on-surface">Skala Pengukuran</h4>' + renderTiers(d.pengukuran) + '</section>';
        }
        html += '<section class="flex flex-col gap-2"><h4 class="font-title text-title-lg text-on-surface">Sistem Bukti</h4>' + renderDaftar(d.sistem_bukti) + '</section>';
      }

      if (d.iku && d.iku.length) {
        html += '<section class="flex flex-col gap-2"><h4 class="font-title text-title-lg text-on-surface">Pemetaan ke IKU (' + d.iku.length + ')</h4>' +
          renderDaftar(d.iku.map(function (i) { return i.kode + ' — ' + i.indikator; })) + '</section>';
      }

      return html;
    }

    $(root).on('click', '[data-action="view"]', function () {
      var ikiId = this.dataset.id;
      bodyDetail.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat detail…</p>';
      linkSub.href = fill(urls.urlSub, ikiId);
      linkEdit.href = fill(urls.urlEdit, ikiId);
      App.modal.open(modalDetail, { title: 'Detail Klaster IKI', trigger: this });

      $.ajax({ url: fill(urls.urlShow, ikiId), method: 'GET', dataType: 'json', globalError: false })
        .done(function (response) {
          bodyDetail.innerHTML = renderDetail(response.data);
          linkSub.hidden = response.data.mendukung_sub !== true;
        })
        .fail(function (xhr) {
          bodyDetail.innerHTML = '<p class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert">' +
            esc(App.ajax.messageFrom(xhr, 'Detail IKI gagal dimuat.')) + '</p>';
        });
    });

    // ---------- Hapus Klaster ----------
    $(root).on('click', '[data-action="delete"]', function () {
      var ikiId = this.dataset.id;
      var baris = list.table.rows().data().toArray().find(function (r) {
        return String(r.iki_id) === String(ikiId);
      });
      var label = baris ? (baris.klaster_kode_tampil || baris.klaster_kode) : 'klaster ini';

      App.notify.confirmDelete('klaster IKI "' + label + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        App.ajax.send(fill(urls.urlItem, ikiId), 'DELETE')
          .done(function (response) {
            App.notify.success(response.message);
            muatUlangAktor();
          })
          .fail(function (xhr) {
            if (xhr.status === 422 || xhr.status === 404) {
              App.notify.error('Tidak dapat dihapus', App.ajax.messageFrom(xhr));
            }
          });
      });
    });

    // ---------- Kalkulator Simulasi Skor IKI (2 Kolom + Slider + Preset) ----------
    var modalSim = document.getElementById('modal-simulasi-iki');
    var formSim = modalSim.querySelector('[data-form-simulasi-iki]');
    var selectAktorSim = document.getElementById('simulasi-aktor');
    var daftarSim = modalSim.querySelector('[data-simulasi-daftar]');
    var hasilSim = modalSim.querySelector('[data-simulasi-hasil]');
    var errorSim = modalSim.querySelector('[data-simulasi-error]');
    var strukturSaatIni = [];
    var hitungTimer = null;

    function renderKontrolItem(item, prefix) {
      var idAttr = 'data-sim-' + prefix + '="' + esc(item.id) + '"';
      var stratAttr = 'data-sim-strategi="' + esc(item.strategi) + '"';

      if (item.strategi === 'persen_skp') {
        return '<div class="flex flex-col gap-2">' +
          '<div class="flex items-center justify-between gap-3">' +
          '<label class="font-label text-label-md text-on-surface-variant">Realisasi SKP (%)</label>' +
          '<div class="flex items-center gap-2">' +
          '<input type="number" min="0" max="100" step="1" value="100" ' + idAttr + ' ' + stratAttr + ' data-sim-number class="ds-input w-24 text-right tabular-nums">' +
          '<span class="font-mono text-body-sm text-on-surface-variant">%</span></div></div>' +
          '<input type="range" min="0" max="100" step="1" value="100" data-sim-range-for="' + esc(prefix + ':' + item.id) + '" class="w-full accent-primary cursor-pointer">' +
          '</div>';
      }
      if (item.strategi === 'proporsional_alpa') {
        return '<div class="flex flex-col gap-2">' +
          '<div class="flex items-center justify-between gap-3">' +
          '<label class="font-label text-label-md text-on-surface-variant">Jumlah alpa (dari 21 hari kerja)</label>' +
          '<div class="flex items-center gap-2">' +
          '<input type="number" min="0" max="21" step="1" value="0" ' + idAttr + ' ' + stratAttr + ' data-sim-number class="ds-input w-24 text-right tabular-nums">' +
          '<span class="font-body text-body-sm text-on-surface-variant">hari</span></div></div>' +
          '<input type="range" min="0" max="21" step="1" value="0" data-sim-range-for="' + esc(prefix + ':' + item.id) + '" class="w-full accent-primary cursor-pointer">' +
          '</div>';
      }
      if (item.strategi === 'tier') {
        var opsi = '<option value="">Belum memenuhi (0%)</option>' + item.tiers.map(function (t) {
          var nilaiPilih = t.min !== null ? t.min : (t.max !== null ? t.max : 0);
          return '<option value="' + esc(nilaiPilih) + '">' + esc(t.label) + ' — ' + esc(App.format.persen(t.skor)) + '</option>';
        }).join('');
        return '<div class="flex flex-col gap-1.5">' +
          '<label class="font-label text-label-md text-on-surface-variant">Tingkat capaian</label>' +
          '<select ' + idAttr + ' ' + stratAttr + ' class="ds-input">' + opsi + '</select></div>';
      }
      return '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
        '<input type="checkbox" ' + idAttr + ' ' + stratAttr + ' class="w-5 h-5 accent-primary">' +
        '<span class="font-body text-body-md text-on-surface">Terpenuhi (' + esc(App.format.persen(item.bobot)) + ')</span></label>';
    }

    function renderStrukturSimulasi(klasterList) {
      strukturSaatIni = klasterList || [];
      if (!strukturSaatIni.length) {
        daftarSim.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Belum ada data IKI untuk kategori ini.</p>';
        return;
      }

      daftarSim.innerHTML = strukturSaatIni.map(function (k) {
        if (k.punya_sub) {
          var subHtml = k.sub_iki.map(function (s) {
            return '<div class="p-3.5 rounded-lg bg-surface-container-low/70 border border-outline-variant flex flex-col gap-2">' +
              '<div class="flex flex-wrap items-center justify-between gap-2">' +
              '<span class="font-title text-title-md text-on-surface"><span class="ds-badge ds-badge-primary font-mono mr-1.5">' + esc(s.kode) + '</span>' + esc(s.klaster) + '</span>' +
              '<span class="font-mono text-body-sm text-on-surface-variant tabular-nums">Maks ' + esc(App.format.angka(s.bobot, 0)) + '%</span></div>' +
              renderKontrolItem(s, 'sub') + '</div>';
          }).join('');

          return '<div class="p-4 rounded-xl border border-outline-variant bg-surface-container-lowest flex flex-col gap-3" data-sim-klaster-card="' + esc(k.id) + '">' +
            '<div class="flex flex-wrap items-center justify-between gap-2">' +
            '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
            '<input type="checkbox" checked data-sim-klaster-toggle="' + esc(k.id) + '" class="w-5 h-5 accent-primary">' +
            '<span class="font-title text-title-md text-on-surface"><span class="font-mono text-primary">' + esc(k.kode_tampil || k.kode) + '</span> — ' + esc(k.klaster) + '</span></label>' +
            '<span class="ds-badge ds-badge-neutral tabular-nums">Plafon ' + esc(App.format.angka(k.bobot, 0)) + '%</span></div>' +
            '<div class="flex flex-col gap-2.5 pl-3 border-l-2 border-primary-container" data-sim-sub-wrap="' + esc(k.id) + '">' + subHtml + '</div>' +
            '</div>';
        }

        return '<div class="p-4 rounded-xl border border-outline-variant bg-surface-container-lowest flex flex-col gap-2.5">' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<span class="font-title text-title-md text-on-surface"><span class="ds-badge ds-badge-primary font-mono mr-1.5">' + esc(k.kode_tampil || k.kode) + '</span>' + esc(k.klaster) + '</span>' +
          '<span class="font-mono text-body-sm text-on-surface-variant tabular-nums">Maks ' + esc(App.format.angka(k.bobot, 0)) + '%</span></div>' +
          renderKontrolItem(k, 'klaster') + '</div>';
      }).join('');
    }

    function terapkanPreset(mode) {
      modalSim.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (el) {
        el.checked = mode !== 'reset';
        el.dispatchEvent(new Event('change', { bubbles: true }));
      });

      var semuaKontrol = modalSim.querySelectorAll('[data-sim-klaster], [data-sim-sub]');
      var indexChecklist = 0;

      semuaKontrol.forEach(function (el) {
        var strategi = el.dataset.simStrategi;
        var key = el.dataset.simKlaster ? ('klaster:' + el.dataset.simKlaster) : ('sub:' + el.dataset.simSub);
        var slider = modalSim.querySelector('[data-sim-range-for="' + CSS.escape(key) + '"]');

        if (strategi === 'persen_skp') {
          var vSkp = mode === 'reset' ? 0 : 100;
          el.value = String(vSkp);
          if (slider) {
            slider.value = String(vSkp);
          }
        } else if (strategi === 'proporsional_alpa') {
          var vAlpa = mode === 'reset' ? 21 : (mode === 'baik' ? 7 : 0);
          el.value = String(vAlpa);
          if (slider) {
            slider.value = String(vAlpa);
          }
        } else if (strategi === 'tier') {
          if (mode === 'reset') {
            el.selectedIndex = 0;
          } else if (mode === 'baik') {
            el.selectedIndex = Math.min(2, el.options.length - 1);
          } else {
            el.selectedIndex = el.options.length > 1 ? 1 : 0;
          }
        } else if (strategi === 'checklist') {
          if (mode === 'reset') {
            el.checked = false;
          } else if (mode === 'maksimal') {
            el.checked = true;
          } else if (mode === 'unggul') {
            el.checked = indexChecklist < 4;
          } else {
            el.checked = indexChecklist < 2;
          }
          indexChecklist++;
        }
      });

      hitungSimulasi();
    }

    function predikatSkor(total) {
      if (total >= 130) {
        return { label: 'Istimewa', cls: 'ds-badge-success' };
      }
      if (total >= 90) {
        return { label: 'Baik', cls: 'ds-badge-primary' };
      }
      if (total >= 70) {
        return { label: 'Cukup', cls: 'ds-badge-warning' };
      }
      return { label: 'Perlu Pembinaan', cls: 'ds-badge-neutral' };
    }

    function hitungSimulasi() {
      errorSim.classList.add('hidden');
      var klasterPayload = {};
      var subPayload = {};

      modalSim.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (el) {
        klasterPayload[el.dataset.simKlasterToggle] = el.checked;
      });
      modalSim.querySelectorAll('[data-sim-klaster]').forEach(function (el) {
        klasterPayload[el.dataset.simKlaster] = el.type === 'checkbox' ? el.checked : el.value;
      });
      modalSim.querySelectorAll('[data-sim-sub]').forEach(function (el) {
        if (!el.disabled) {
          subPayload[el.dataset.simSub] = el.type === 'checkbox' ? el.checked : el.value;
        }
      });

      App.ajax.send(urls.urlSimulasi, 'POST', {
        aktor: selectAktorSim.value,
        klaster: klasterPayload,
        sub: subPayload
      }, { globalError: false })
        .done(function (response) {
          var d = response.data;
          var p = predikatSkor(d.total_skor);
          var badge = hasilSim.querySelector('[data-simulasi-predikat]');
          badge.className = 'ds-badge ' + p.cls;
          badge.textContent = p.label;

          hasilSim.querySelector('[data-simulasi-total]').textContent = App.format.persen(d.total_skor);
          hasilSim.querySelector('[data-simulasi-skp]').textContent = App.format.persen(d.skor_skp);
          hasilSim.querySelector('[data-simulasi-insentif]').textContent = App.format.persen(d.skor_insentif);
          hasilSim.querySelector('[data-simulasi-bar]').style.width = Math.min(100, Math.max(0, (d.total_skor / 150) * 100)) + '%';

          hasilSim.querySelector('[data-simulasi-rincian]').innerHTML = (d.klaster || []).map(function (k) {
            return '<div class="flex items-center justify-between gap-2 text-body-sm">' +
              '<span class="font-body text-on-surface truncate"><strong class="font-mono text-primary">' + esc(k.kode_tampil || k.kode) + '</strong> ' + esc(k.klaster) + '</span>' +
              '<span class="font-mono text-on-surface tabular-nums whitespace-nowrap">' + esc(App.format.angka(k.skor, 2)) + '% / ' + esc(App.format.angka(k.bobot, 0)) + '%</span></div>';
          }).join('');
        })
        .fail(function (xhr) {
          errorSim.textContent = App.ajax.messageFrom(xhr, 'Gagal menghitung simulasi skor IKI.');
          errorSim.classList.remove('hidden');
        });
    }

    function jadwalkanHitung() {
      if (hitungTimer) {
        window.clearTimeout(hitungTimer);
      }
      hitungTimer = window.setTimeout(hitungSimulasi, 120);
    }

    function muatStrukturSimulasi(aktor) {
      errorSim.classList.add('hidden');
      daftarSim.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat daftar komponen IKI…</p>';

      $.ajax({
        url: urls.urlSimulasiStruktur,
        method: 'GET',
        dataType: 'json',
        data: { aktor: aktor },
        globalError: false
      })
        .done(function (response) {
          renderStrukturSimulasi(response.data.klaster);
          terapkanPreset('baik');
        })
        .fail(function (xhr) {
          daftarSim.innerHTML = '<p class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md">' +
            esc(App.ajax.messageFrom(xhr, 'Gagal memuat komponen simulasi.')) + '</p>';
        });
    }

    $(root).on('click', '[data-action="buka-simulasi"]', function () {
      selectAktorSim.value = aktorAktif;
      $(selectAktorSim).trigger('change.select2');
      App.modal.open(modalSim, { title: 'Simulator Input Capaian & Skor IKI', trigger: this });
      muatStrukturSimulasi(selectAktorSim.value);
    });

    $(selectAktorSim).on('change', function () {
      muatStrukturSimulasi(this.value);
    });

    $(modalSim).on('click', '[data-sim-preset]', function () {
      terapkanPreset(this.dataset.simPreset);
    });

    // Sinkronisasi slider <-> input angka
    $(modalSim).on('input', '[data-sim-range-for]', function () {
      var parts = this.dataset.simRangeFor.split(':');
      var target = modalSim.querySelector('[data-sim-' + parts[0] + '="' + CSS.escape(parts[1]) + '"]');
      if (target) {
        target.value = this.value;
        jadwalkanHitung();
      }
    });

    $(modalSim).on('input', '[data-sim-number]', function () {
      var key = this.dataset.simKlaster ? ('klaster:' + this.dataset.simKlaster) : ('sub:' + this.dataset.simSub);
      var slider = modalSim.querySelector('[data-sim-range-for="' + CSS.escape(key) + '"]');
      if (slider) {
        slider.value = this.value;
      }
      jadwalkanHitung();
    });

    $(modalSim).on('change', '[data-sim-klaster-toggle]', function () {
      var klasterId = this.dataset.simKlasterToggle;
      var aktif = this.checked;
      var wrap = modalSim.querySelector('[data-sim-sub-wrap="' + CSS.escape(klasterId) + '"]');
      if (wrap) {
        wrap.classList.toggle('opacity-50', !aktif);
        wrap.querySelectorAll('input, select').forEach(function (el) {
          el.disabled = !aktif;
        });
      }
      jadwalkanHitung();
    });

    $(modalSim).on('change', 'select[data-sim-klaster], select[data-sim-sub], input[type="checkbox"][data-sim-klaster], input[type="checkbox"][data-sim-sub]', function () {
      jadwalkanHitung();
    });

    $(formSim).on('submit', function (event) {
      event.preventDefault();
      hitungSimulasi();
    });
  });
})(window.jQuery);
