(function ($) {
  'use strict';

  /*
   * Simulator Remunerasi (per jabatan).
   * - Jabatan dipilih untuk Dosen maupun Tendik; nominal = JV × PIR.
   * - Dosen: status BKD (M/TM) dihitung dari panel "Simulasi BKD". Pratinjau di browser
   *   memakai aturan yang sama dengan server (App\Actions\Bkd\HitungStatusBkd), tetapi angka
   *   resmi tetap dari respons server.
   */
  $(function () {
    var BATAS_WAKTU = 15000;
    var App = window.App;
    var root = document.querySelector('[data-remun-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var plafon = Number(root.dataset.plafon || 200);
    var ambangBkd = null;
    try {
      ambangBkd = JSON.parse(root.dataset.ambangBkd || 'null');
    } catch (e) {
      ambangBkd = null;
    }
    var PREDIKAT = [
      { label: 'Istimewa', min: 130, badge: 'ds-badge-success' },
      { label: 'Sangat Baik', min: 110, badge: 'ds-badge-success' },
      { label: 'Baik', min: 90, badge: 'ds-badge-primary' },
      { label: 'Cukup', min: 70, badge: 'ds-badge-warning' },
      { label: 'Kurang', min: 0, badge: 'ds-badge-error' }
    ];
    var KOLOM_SKS = ['sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang'];

    var aktor = root.dataset.aktorAktif || 'dosen';
    var daftarJabatan = [];
    var jabatanTerpilih = null;
    var timerHitung = null;
    var urutanStruktur = 0;
    var urutanSimulasi = 0;
    var hasilAktif = null;

    var $q = function (sel) { return root.querySelector(sel); };
    var controlList = $q('[data-simulasi-daftar]');
    var result = $q('[data-hasil-remun]');
    var errorBox = $q('[data-simulasi-error]');
    var selectJabatan = $q('[data-jabatan-select]');
    var panelBkd = $q('[data-panel-bkd]');
    var tombolSimpan = $q('[data-simpan-perbandingan]');
    var petunjuk = $q('[data-pilih-jabatan-hint]');

    /* ---------- util ---------- */

    function esc(value) {
      return App.table.esc(value);
    }

    function seratus(nilai) {
      var n = parseFloat(String(nilai === undefined || nilai === null || nilai === '' ? 0 : nilai).replace(',', '.'));
      return isNaN(n) ? 0 : Math.round(n * 100);
    }

    function fmtSks(nilaiSeratus) {
      return (nilaiSeratus / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    function rupiah(nilai) {
      return nilai === null || nilai === undefined ? '–' : App.format.nilai(nilai, 'Rupiah');
    }

    function persen(nilai) {
      return Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '%';
    }

    function predikatDari(skor) {
      for (var i = 0; i < PREDIKAT.length; i++) {
        if (skor >= PREDIKAT[i].min) {
          return PREDIKAT[i];
        }
      }
      return PREDIKAT[PREDIKAT.length - 1];
    }

    function aturBadge(el, kelas, teks) {
      el.className = 'ds-badge ' + kelas;
      el.textContent = teks;
    }

    /* ---------- tabel perbandingan ---------- */

    function renderRupiah(nilai, type) {
      if (nilai === null || nilai === undefined) {
        return type === 'display' ? '–' : -1;
      }
      return type === 'display' ? App.table.esc(App.format.nilai(nilai, 'Rupiah')) : Number(nilai);
    }

    function renderStatusBkd(nilai, type) {
      var label = {
        memenuhi: 'Memenuhi (M)',
        tidak_memenuhi: 'Tidak Memenuhi (TM)',
        belum_diketahui: 'Belum diketahui',
        tidak_berlaku: 'Tidak berlaku'
      }[nilai] || '–';
      if (type !== 'display') {
        return label;
      }
      var kelas = nilai === 'memenuhi' ? 'ds-badge-success' : (nilai === 'tidak_memenuhi' ? 'ds-badge-error' : 'ds-badge-neutral');
      return '<span class="ds-badge ' + kelas + '">' + App.table.esc(label) + '</span>';
    }

    var tabelPerbandingan = App.table.create('#tabel-perbandingan-remunerasi', {
      url: urls.urlPerbandingan,
      columns: [
        { data: 'nama_skenario', responsivePriority: 1, render: App.table.text },
        { data: 'tahun', responsivePriority: 8, render: App.table.text },
        {
          data: 'aktor',
          responsivePriority: 7,
          render: function (nilai, type) {
            var label = { dosen: 'Dosen', tendik: 'Tendik' }[nilai] || nilai;
            return type === 'display' ? App.table.esc(label) : label;
          }
        },
        {
          data: null,
          responsivePriority: 2,
          render: function (row, type) {
            var label = row.nama_jabatan + ' — ' + row.grade;
            return type === 'display' ? App.table.esc(label) : label;
          }
        },
        {
          data: 'total_skor',
          className: 'ds-num dt-body-center whitespace-nowrap',
          responsivePriority: 3,
          render: function (nilai, type) {
            return type === 'display' ? App.table.esc(App.format.persen(nilai)) : Number(nilai);
          }
        },
        { data: 'predikat', responsivePriority: 6, defaultContent: '–', render: App.table.text },
        { data: 'status_bkd', responsivePriority: 5, render: renderStatusBkd },
        { data: 'p1_tetap_bulanan', className: 'ds-num dt-body-left', responsivePriority: 9, render: renderRupiah },
        { data: 'p2_dibayar', className: 'ds-num dt-body-left', responsivePriority: 9, render: renderRupiah },
        { data: 'total_estimasi', className: 'ds-num dt-body-left', responsivePriority: 4, render: renderRupiah },
        {
          data: 'created_at',
          responsivePriority: 10,
          render: function (nilai, type) {
            if (type !== 'display' || !nilai) {
              return nilai;
            }
            return App.table.esc(new Date(nilai).toLocaleString('id-ID'));
          }
        },
        {
          data: 'id',
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          responsivePriority: 1,
          render: function (id) {
            return App.table.actions(id, ['delete']);
          }
        }
      ]
    });

    /* ---------- jabatan ---------- */

    function muatJabatan() {
      selectJabatan.replaceChildren(new Option('Memuat pilihan jabatan…', ''));
      selectJabatan.disabled = true;
      $q('[data-rubrik-state]').textContent = 'Memuat pilihan jabatan…';

      $.ajax({
        url: urls.urlData,
        method: 'GET',
        dataType: 'json',
        timeout: BATAS_WAKTU,
        globalError: false
      }).done(function (response) {
        daftarJabatan = response.data || [];
        selectJabatan.replaceChildren(new Option(daftarJabatan.length ? 'Pilih jabatan' : 'Jabatan belum tersedia', ''));
        daftarJabatan.forEach(function (row) {
          selectJabatan.add(new Option(row.nama_jabatan + ' — Grade ' + row.grade, row.id));
        });
        selectJabatan.disabled = daftarJabatan.length === 0;
        $q('[data-rubrik-state]').textContent = daftarJabatan.length
          ? daftarJabatan.length + ' jabatan dengan Grade dan JV lengkap untuk TA ' + (response.meta.tahun || 'terpilih') + '.'
          : (response.meta.konfigurasi_lengkap
            ? 'Belum ada jabatan dengan Grade dan nilai JV lengkap.'
            : 'Lengkapi PIR pada Pengaturan Remunerasi terlebih dahulu.');
        aturKetersediaanIsian();
      }).fail(function (xhr) {
        selectJabatan.replaceChildren(new Option('Pilihan jabatan gagal dimuat', ''));
        $q('[data-rubrik-state]').textContent = App.ajax.messageFrom(xhr, 'Pilihan jabatan gagal dimuat.');
      });
    }

    function pilihJabatan(id) {
      jabatanTerpilih = id ? daftarJabatan.find(function (item) { return item.id === id; }) || null : null;
      var info = $q('[data-jabatan-info]');
      info.hidden = !jabatanTerpilih;
      if (jabatanTerpilih) {
        $q('[data-info-grade]').textContent = jabatanTerpilih.grade;
        $q('[data-info-jv]').textContent = App.format.angka(jabatanTerpilih.nilai_jv, 0);
        $q('[data-info-dasar]').textContent = rupiah(jabatanTerpilih.jumlah_remun_100);
      }
      aturKetersediaanIsian();
      jadwalkanHitung();
    }

    /* ---------- BKD (pratinjau lokal) ---------- */

    function klasifikasi() {
      var pilih = root.querySelector('[data-bkd-klasifikasi]:checked');
      return pilih ? pilih.value : 'dosen_murni';
    }

    function nilaiSks() {
      var hasil = {};
      KOLOM_SKS.forEach(function (kolom) {
        var input = root.querySelector('[data-bkd-sks="' + kolom + '"]');
        hasil[kolom] = input ? input.value : '0';
      });
      return hasil;
    }

    function hitungBkdLokal() {
      if (!ambangBkd) {
        return null;
      }
      var s = nilaiSks();
      var a = function (k) { return seratus(ambangBkd[k]); };
      var n = function (k) { return seratus(s[k]); };
      var total = n('sks_pendidikan') + n('sks_penelitian') + n('sks_pkm') + n('sks_penunjang');
      var cek = [
        { label: 'Total ' + fmtSks(a('bkd_min_total_sks')) + '–' + fmtSks(a('bkd_max_total_sks')) + ' SKS', nilai: total, lulus: total >= a('bkd_min_total_sks') && total <= a('bkd_max_total_sks') },
        { label: 'Pendidikan ≥ ' + fmtSks(a('bkd_min_pendidikan_sks')), nilai: n('sks_pendidikan'), lulus: n('sks_pendidikan') >= a('bkd_min_pendidikan_sks') },
        { label: 'Penelitian ≥ ' + fmtSks(a('bkd_min_penelitian_sks')), nilai: n('sks_penelitian'), lulus: n('sks_penelitian') >= a('bkd_min_penelitian_sks') },
        { label: 'Pengabdian ≥ ' + fmtSks(a('bkd_min_pkm_sks')), nilai: n('sks_pkm'), lulus: n('sks_pkm') >= a('bkd_min_pkm_sks') },
        { label: 'Penunjang ≥ ' + fmtSks(a('bkd_min_penunjang_sks')), nilai: n('sks_penunjang'), lulus: n('sks_penunjang') >= a('bkd_min_penunjang_sks') }
      ];
      if (klasifikasi() === 'dosen_murni') {
        var dikLit = n('sks_pendidikan') + n('sks_penelitian');
        cek.push({ label: 'Dik + Lit ≥ ' + fmtSks(a('bkd_dm_min_dik_lit_sks')) + ' (DM)', nilai: dikLit, lulus: dikLit >= a('bkd_dm_min_dik_lit_sks') });
      }
      return {
        total: total,
        cek: cek,
        memenuhi: cek.every(function (c) { return c.lulus; })
      };
    }

    function renderBkd() {
      var hasil = hitungBkdLokal();
      if (!hasil) {
        return;
      }
      $q('[data-bkd-total]').textContent = fmtSks(hasil.total);
      var badge = $q('[data-bkd-badge]');
      badge.className = 'ds-badge inline-flex items-center gap-1 ' + (hasil.memenuhi ? 'ds-badge-success' : 'ds-badge-error');
      $q('[data-bkd-badge-label]').textContent = hasil.memenuhi ? 'Memenuhi (M)' : 'Tidak Memenuhi (TM)';

      $q('[data-bkd-cek]').innerHTML = hasil.cek.map(function (c) {
        return '<li class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-md ' +
          (c.lulus ? 'bg-surface-container-low text-on-surface' : 'bg-error-container text-on-error-container') + '">' +
          '<span class="font-body text-body-sm">' + (c.lulus ? '✓ ' : '✕ ') + esc(c.label) + '</span>' +
          '<span class="font-mono text-body-sm tabular-nums">' + esc(fmtSks(c.nilai)) + '</span></li>';
      }).join('');
    }

    function isiBkdMinimal() {
      if (!ambangBkd) {
        return;
      }
      var a = function (k) { return seratus(ambangBkd[k]); };
      var v = {
        sks_pendidikan: a('bkd_min_pendidikan_sks'),
        sks_penelitian: a('bkd_min_penelitian_sks'),
        sks_pkm: a('bkd_min_pkm_sks'),
        sks_penunjang: a('bkd_min_penunjang_sks')
      };
      if (klasifikasi() === 'dosen_murni') {
        var kurangDikLit = a('bkd_dm_min_dik_lit_sks') - (v.sks_pendidikan + v.sks_penelitian);
        if (kurangDikLit > 0) {
          v.sks_pendidikan += kurangDikLit;
        }
      }
      var total = v.sks_pendidikan + v.sks_penelitian + v.sks_pkm + v.sks_penunjang;
      if (total < a('bkd_min_total_sks')) {
        // DM: tambahkan ke Pendidikan; DTT: tugas tambahan masuk Penunjang.
        var kolom = klasifikasi() === 'dosen_murni' ? 'sks_pendidikan' : 'sks_penunjang';
        v[kolom] += a('bkd_min_total_sks') - total;
      }
      KOLOM_SKS.forEach(function (k) {
        root.querySelector('[data-bkd-sks="' + k + '"]').value = (v[k] / 100).toString();
      });
    }

    /* ---------- IKI ---------- */

    function subjekSiap() {
      if (!jabatanTerpilih) {
        return false;
      }
      return aktor !== 'dosen' || Boolean(ambangBkd);
    }

    function aturKetersediaanIsian() {
      var tersedia = subjekSiap();
      root.querySelectorAll('[data-preset-skor]').forEach(function (button) {
        button.disabled = !tersedia;
      });
      controlList.querySelectorAll('input, select').forEach(function (input) {
        var wadahSub = input.closest('[data-sim-sub-wrap]');
        var toggleInduk = wadahSub
          ? root.querySelector('[data-sim-klaster-toggle="' + CSS.escape(wadahSub.dataset.simSubWrap) + '"]')
          : null;
        input.disabled = !tersedia || Boolean(toggleInduk && !toggleInduk.checked);
      });
      petunjuk.hidden = tersedia;
      if (!tersedia) {
        $q('[data-pilih-jabatan-teks]').textContent = !jabatanTerpilih
          ? 'Pilih jabatan terlebih dahulu untuk mengaktifkan capaian IKI.'
          : 'Ketentuan BKD belum diatur, jadi simulasi dosen belum bisa dihitung.';
      }
    }

    function kontrolAngka(item, prefix, opsi) {
      var idAttr = 'data-sim-' + prefix + '="' + esc(item.id) + '"';
      var controlKey = prefix + ':' + item.id;
      var controlId = 'sim-' + prefix + '-' + item.id;
      return '<div class="flex flex-col gap-2">' +
        '<div class="flex items-center justify-between gap-3">' +
        '<label for="' + esc(controlId) + '" class="font-label text-label-md text-on-surface-variant">' + esc(opsi.label) + '</label>' +
        '<input id="' + esc(controlId) + '" type="number" min="0" max="' + opsi.max + '" step="1" value="' + opsi.awal + '" ' +
        idAttr + ' data-sim-strategi="' + esc(item.strategi) + '" data-sim-number class="ds-input w-24 text-right tabular-nums"></div>' +
        '<input type="range" min="0" max="' + opsi.max + '" step="1" value="' + opsi.awal + '" data-sim-range-for="' + esc(controlKey) +
        '" aria-label="' + esc(opsi.label) + '" class="w-full accent-primary cursor-pointer"></div>';
    }

    function renderKontrol(item, prefix) {
      if (item.strategi === 'persen_skp') {
        return kontrolAngka(item, prefix, { label: 'Realisasi SKP (%)', max: 100, awal: 0 });
      }
      if (item.strategi === 'proporsional_alpa') {
        // Skor = bobot × (1 − alpa/21); 21 hari alpa = skor 0.
        return kontrolAngka(item, prefix, { label: 'Jumlah alpa (hari, makin sedikit makin baik)', max: 21, awal: 21 });
      }
      var idAttr = 'data-sim-' + prefix + '="' + esc(item.id) + '"';
      var controlId = 'sim-' + prefix + '-' + item.id;
      if (item.strategi === 'tier') {
        var options = '<option value="">Belum memenuhi</option>' + item.tiers.map(function (tier) {
          var input = tier.min !== null ? tier.min : (tier.max !== null ? tier.max : 0);
          return '<option value="' + esc(input) + '" data-skor-tier="' + esc(tier.skor) + '">' + esc(tier.label) + ' — ' +
            esc(App.format.persen(tier.skor)) + '</option>';
        }).join('');
        return '<div class="flex flex-col gap-1.5">' +
          '<label for="' + esc(controlId) + '" class="font-label text-label-md text-on-surface-variant">Tingkat capaian</label>' +
          '<select id="' + esc(controlId) + '" ' + idAttr + ' data-sim-strategi="tier" class="ds-input">' + options + '</select></div>';
      }
      return '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
        '<input type="checkbox" ' + idAttr + ' data-sim-strategi="' + esc(item.strategi) + '" class="w-5 h-5 accent-primary">' +
        '<span class="font-body text-body-md text-on-surface">Terpenuhi (' + esc(App.format.persen(item.bobot)) + ')</span></label>';
    }

    function barKontribusi(id, bobot) {
      return '<div class="flex items-center gap-2 min-w-[9rem]" title="Kontribusi ke skor">' +
        '<div class="flex-1 h-2 rounded-full bg-surface-container-high overflow-hidden">' +
        '<div class="h-full bg-primary transition-[width] duration-300" style="width:0%" data-kontribusi-bar="' + esc(id) + '"></div></div>' +
        '<span class="font-mono text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap" data-kontribusi-teks="' + esc(id) + '">0 / ' +
        esc(App.format.angka(bobot, 0)) + '</span></div>';
    }

    function renderItem(item, prefix, denganBar) {
      return '<div class="p-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant flex flex-col gap-2">' +
        '<div class="flex flex-wrap items-center justify-between gap-2">' +
        '<span class="font-title text-title-sm text-on-surface"><span class="ds-badge ds-badge-primary font-mono mr-1.5">' +
        esc(item.kode_tampil || item.kode) + '</span>' + esc(item.klaster) + '</span>' +
        (denganBar ? barKontribusi(item.id, item.bobot)
          : '<span class="font-mono text-body-sm text-on-surface-variant tabular-nums">Maks. ' + esc(App.format.angka(item.bobot, 0)) + '%</span>') +
        '</div>' + renderKontrol(item, prefix) + '</div>';
    }

    function renderStruktur(daftar) {
      daftar = daftar || [];
      if (!daftar.length) {
        controlList.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Skema IKI kategori ini belum tersedia.</p>';
        aturKetersediaanIsian();
        return;
      }

      var bobotTotal = daftar.reduce(function (jumlah, k) { return jumlah + Number(k.bobot || 0); }, 0);
      $q('[data-info-bobot-skema]').textContent = 'Bobot maks. skema: ' + persen(bobotTotal);

      controlList.innerHTML = daftar.map(function (klaster) {
        if (!klaster.punya_sub) {
          return renderItem(klaster, 'klaster', true);
        }
        var subItems = klaster.sub_iki.map(function (sub) {
          return renderItem(sub, 'sub', false);
        }).join('');

        return '<fieldset class="p-4 rounded-xl border border-outline-variant bg-surface-container-lowest flex flex-col gap-3">' +
          '<legend class="px-1 font-title text-title-md text-on-surface">' +
          esc(klaster.kode_tampil || klaster.kode) + ' — ' + esc(klaster.klaster) + '</legend>' +
          '<div class="flex flex-wrap items-center justify-between gap-3">' +
          '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
          '<input type="checkbox" checked data-sim-klaster-toggle="' + esc(klaster.id) + '" class="w-5 h-5 accent-primary">' +
          '<span class="font-body text-body-md text-on-surface">Aktifkan klaster ini</span></label>' +
          barKontribusi(klaster.id, klaster.bobot) + '</div>' +
          '<div class="flex flex-col gap-3 pl-3 border-l-2 border-primary-container" data-sim-sub-wrap="' +
          esc(klaster.id) + '">' + subItems + '</div></fieldset>';
      }).join('');
      aturKetersediaanIsian();
    }

    function muatStruktur() {
      var requestId = ++urutanStruktur;
      controlList.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat komponen IKI…</p>';
      $.ajax({
        url: urls.urlStruktur,
        method: 'GET',
        dataType: 'json',
        data: { aktor: aktor },
        timeout: BATAS_WAKTU,
        globalError: false
      }).done(function (response) {
        if (requestId !== urutanStruktur) {
          return;
        }
        renderStruktur(response.data.klaster);
        jadwalkanHitung();
      }).fail(function (xhr) {
        if (requestId !== urutanStruktur) {
          return;
        }
        controlList.replaceChildren();
        var pesan = document.createElement('p');
        pesan.className = 'font-body text-body-md text-error';
        pesan.setAttribute('role', 'alert');
        pesan.textContent = App.ajax.messageFrom(xhr, 'Komponen IKI gagal dimuat.');
        var ulang = document.createElement('button');
        ulang.type = 'button';
        ulang.className = 'min-h-11 px-4 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-lg';
        ulang.dataset.retryStruktur = '';
        ulang.textContent = 'Coba muat ulang';
        controlList.append(pesan, ulang);
      });
    }

    function ambilIsian() {
      var klaster = {};
      var sub = {};
      root.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (toggle) {
        klaster[toggle.dataset.simKlasterToggle] = toggle.checked;
      });
      root.querySelectorAll('[data-sim-klaster]').forEach(function (input) {
        klaster[input.dataset.simKlaster] = input.type === 'checkbox' ? input.checked : input.value;
      });
      root.querySelectorAll('[data-sim-sub]').forEach(function (input) {
        if (!input.disabled) {
          sub[input.dataset.simSub] = input.type === 'checkbox' ? input.checked : input.value;
        }
      });
      return { klaster: klaster, sub: sub };
    }

    function payloadSimulasi() {
      var isian = ambilIsian();
      var payload = { aktor: aktor, jabatan_id: jabatanTerpilih.id, klaster: isian.klaster, sub: isian.sub };
      if (aktor === 'dosen') {
        payload.klasifikasi_dosen = klasifikasi();
        var sks = nilaiSks();
        KOLOM_SKS.forEach(function (k) {
          payload[k] = sks[k] === '' ? '0' : sks[k];
        });
      }
      return payload;
    }

    /* ---------- hasil ---------- */

    function updateKontribusi(rincian) {
      (rincian || []).forEach(function (k) {
        var bar = root.querySelector('[data-kontribusi-bar="' + CSS.escape(k.id) + '"]');
        var teks = root.querySelector('[data-kontribusi-teks="' + CSS.escape(k.id) + '"]');
        var bobot = Number(k.bobot || 0);
        if (bar) {
          bar.style.width = (bobot > 0 ? Math.min(100, Number(k.skor) / bobot * 100) : 0) + '%';
        }
        if (teks) {
          teks.textContent = App.format.angka(k.skor, 2) + ' / ' + App.format.angka(bobot, 0);
        }
      });
    }

    function tampilkanHasil(data) {
      hasilAktif = data;
      tombolSimpan.disabled = false;
      errorBox.classList.add('hidden');
      $q('[data-status-awal]').classList.add('hidden');

      var skor = Number(data.total_skor);
      $q('[data-hasil-skor]').textContent = persen(skor);
      $q('[data-hasil-skp]').textContent = persen(data.skor_skp);
      $q('[data-hasil-insentif]').textContent = persen(data.skor_insentif);
      $q('[data-skor-isi]').style.width = Math.min(100, skor / plafon * 100) + '%';

      var penanda = $q('[data-penanda-bobot]');
      var bobotMaks = Number(data.bobot_maks_skema);
      penanda.classList.toggle('hidden', !(bobotMaks > 0 && bobotMaks < plafon));
      penanda.style.left = Math.min(100, bobotMaks / plafon * 100) + '%';
      penanda.title = 'Skor maksimum yang bisa dicapai skema ini: ' + persen(bobotMaks);
      $q('[data-info-bobot-skema]').textContent = 'Bobot maks. skema: ' + persen(bobotMaks) +
        (data.plafon_tak_terjangkau ? ' (plafon tak terjangkau)' : '');

      var predikat = predikatDari(skor);
      aturBadge($q('[data-hasil-predikat]'), predikat.badge, predikat.label);
      var berikut = data.predikat_berikutnya;
      $q('[data-predikat-berikutnya-teks]').textContent = berikut
        ? (Number(berikut.min) > bobotMaks
          ? 'Predikat ' + berikut.label + ' (≥ ' + berikut.min + ') di atas skor maksimum skema ini.'
          : 'Butuh ' + App.format.angka(berikut.selisih, 2) + ' poin lagi untuk predikat ' + berikut.label + ' (≥ ' + berikut.min + ').')
        : 'Predikat tertinggi sudah tercapai.';

      var banner = $q('[data-bkd-banner]');
      var tm = data.status_bkd === 'tidak_memenuhi';
      banner.classList.remove('hidden', 'bg-error-container', 'text-on-error-container', 'bg-primary-container', 'text-on-primary-container');
      banner.classList.add(tm ? 'bg-error-container' : 'bg-primary-container', tm ? 'text-on-error-container' : 'text-on-primary-container');
      $q('[data-bkd-banner-ikon-ok]').classList.toggle('hidden', tm);
      $q('[data-bkd-banner-ikon-tm]').classList.toggle('hidden', !tm);
      $q('[data-status-pencairan]').textContent = data.status_pencairan;
      var hilang = $q('[data-p2-hilang]');
      hilang.classList.toggle('hidden', !tm);
      hilang.textContent = tm ? 'P2 sesuai skor sebesar ' + rupiah(data.p2_hilang) + ' per bulan tidak dibayarkan.' : '';

      $q('[data-hasil-dasar]').textContent = rupiah(data.jumlah_remun_100);
      $q('[data-hasil-p1]').textContent = rupiah(data.p1_tetap_bulanan);
      $q('[data-hasil-p2]').textContent = rupiah(data.p2_dibayar) + (tm ? ' (TM)' : '');
      $q('[data-hasil-p2-plafon]').textContent = rupiah(data.p2_plafon);
      $q('[data-hasil-total]').textContent = rupiah(data.total_estimasi);
      $q('[data-hasil-semester]').textContent = rupiah((Number(data.total_estimasi) * 6).toFixed(4));

      updateKontribusi(data.rincian_klaster);
    }

    function resetHasil(pesan) {
      hasilAktif = null;
      tombolSimpan.disabled = true;
      aturBadge($q('[data-hasil-predikat]'), 'ds-badge-neutral', 'Belum dihitung');
      ['skp', 'insentif', 'skor', 'dasar', 'p1', 'p2-plafon', 'p2', 'total', 'semester'].forEach(function (nama) {
        $q('[data-hasil-' + nama + ']').textContent = '–';
      });
      $q('[data-skor-isi]').style.width = '0%';
      $q('[data-bkd-banner]').classList.add('hidden');
      var awal = $q('[data-status-awal]');
      awal.classList.remove('hidden');
      awal.textContent = pesan;
      errorBox.classList.add('hidden');
    }

    function hitungSimulasi() {
      if (!subjekSiap()) {
        return;
      }
      var requestId = ++urutanSimulasi;
      App.ajax.send(urls.urlSimulasi, 'POST', payloadSimulasi(), { globalError: false, timeout: BATAS_WAKTU })
        .done(function (response) {
          if (requestId === urutanSimulasi) {
            tampilkanHasil(response.data);
          }
        })
        .fail(function (xhr) {
          if (requestId !== urutanSimulasi) {
            return;
          }
          errorBox.textContent = App.ajax.messageFrom(xhr, 'Simulasi gagal dihitung.');
          errorBox.classList.remove('hidden');
          $q('[data-status-awal]').textContent = 'Estimasi belum tersedia. Periksa pesan galat, lalu coba lagi.';
        });
    }

    function jadwalkanHitung() {
      urutanSimulasi++;
      window.clearTimeout(timerHitung);
      if (!subjekSiap()) {
        resetHasil(jabatanTerpilih
          ? 'Ketentuan BKD belum diatur di Pengaturan Remunerasi.'
          : 'Pilih jabatan terlebih dahulu agar estimasi dapat dihitung.');
        return;
      }
      tombolSimpan.disabled = true;
      $q('[data-status-awal]').textContent = 'Menghitung estimasi…';
      timerHitung = window.setTimeout(hitungSimulasi, 300);
    }

    /* ---------- tab ---------- */

    function terapkanAktor() {
      root.querySelectorAll('[data-tab-aktor]').forEach(function (button) {
        var aktif = button.dataset.tabAktor === aktor;
        button.setAttribute('aria-selected', aktif ? 'true' : 'false');
        button.classList.toggle('bg-primary', aktif);
        button.classList.toggle('text-on-primary', aktif);
        button.classList.toggle('border-primary', aktif);
        button.classList.toggle('bg-surface-container-lowest', !aktif);
        button.classList.toggle('text-on-surface', !aktif);
        button.classList.toggle('border-outline-variant', !aktif);
      });
      panelBkd.hidden = aktor !== 'dosen';
      $q('[data-nomor-iki]').textContent = aktor === 'dosen' ? '3' : '2';
    }

    /* ---------- event ---------- */

    root.querySelectorAll('[data-tab-aktor]').forEach(function (button) {
      button.addEventListener('click', function () {
        if (aktor === button.dataset.tabAktor) {
          return;
        }
        aktor = button.dataset.tabAktor;
        terapkanAktor();
        resetHasil('Menyiapkan komponen IKI…');
        muatStruktur();
      });
    });

    $(selectJabatan).on('change', function () {
      pilihJabatan(selectJabatan.value);
    });

    $(root).on('input change', '[data-bkd-sks], [data-bkd-klasifikasi]', function () {
      renderBkd();
      jadwalkanHitung();
    });

    $(root).on('click', '[data-bkd-preset]', function () {
      if (this.dataset.bkdPreset === 'minimal') {
        isiBkdMinimal();
      } else {
        root.querySelectorAll('[data-bkd-sks]').forEach(function (input) { input.value = '0'; });
      }
      renderBkd();
      jadwalkanHitung();
    });

    $(root).on('click', '[data-retry-struktur]', muatStruktur);

    $(root).on('input change', '[data-simulasi-daftar] input, [data-simulasi-daftar] select', function () {
      var input = this;
      if (input.matches('[data-sim-number]')) {
        var key = input.dataset.simKlaster ? 'klaster:' + input.dataset.simKlaster : 'sub:' + input.dataset.simSub;
        root.querySelectorAll('[data-sim-range-for]').forEach(function (range) {
          if (range.dataset.simRangeFor === key) {
            range.value = input.value;
          }
        });
      } else if (input.matches('[data-sim-range-for]')) {
        var bagian = input.dataset.simRangeFor.split(':');
        var number = root.querySelector('[data-sim-' + bagian[0] + '="' + CSS.escape(bagian[1]) + '"]');
        if (number) {
          number.value = input.value;
        }
      } else if (input.matches('[data-sim-klaster-toggle]')) {
        var wrap = root.querySelector('[data-sim-sub-wrap="' + CSS.escape(input.dataset.simKlasterToggle) + '"]');
        if (wrap) {
          wrap.querySelectorAll('input, select').forEach(function (control) {
            control.disabled = !input.checked;
          });
        }
      }
      jadwalkanHitung();
    });

    $(root).on('click', '[data-preset-skor]', function () {
      var maksimal = this.dataset.presetSkor === 'maksimal';
      root.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (toggle) {
        toggle.checked = maksimal;
      });
      root.querySelectorAll('[data-sim-klaster], [data-sim-sub]').forEach(function (input) {
        // Untuk alpa, capaian terbaik = 0 hari.
        var terbalik = input.dataset.simStrategi === 'proporsional_alpa';
        if (input.type === 'checkbox') {
          input.checked = maksimal;
        } else if (input.tagName === 'SELECT') {
          var terbaik = 0;
          Array.prototype.forEach.call(input.options, function (option, index) {
            if (Number(option.dataset.skorTier || 0) > Number(input.options[terbaik].dataset.skorTier || 0)) {
              terbaik = index;
            }
          });
          input.selectedIndex = maksimal ? terbaik : 0;
        } else {
          input.value = maksimal !== terbalik ? input.max : input.min;
        }
        var key = (input.dataset.simKlaster ? 'klaster:' + input.dataset.simKlaster : 'sub:' + input.dataset.simSub);
        root.querySelectorAll('[data-sim-range-for]').forEach(function (range) {
          if (range.dataset.simRangeFor === key) {
            range.value = input.value;
          }
        });
      });
      root.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (toggle) {
        var wrap = root.querySelector('[data-sim-sub-wrap="' + CSS.escape(toggle.dataset.simKlasterToggle) + '"]');
        if (wrap) {
          wrap.querySelectorAll('input, select').forEach(function (control) {
            control.disabled = !toggle.checked || !subjekSiap();
          });
        }
      });
      jadwalkanHitung();
    });

    $(root).on('click', '[data-simpan-perbandingan]', function () {
      if (!subjekSiap() || !hasilAktif || this.disabled) {
        return;
      }
      var tombol = this;
      var payload = payloadSimulasi();
      payload.nama_skenario = $q('[data-nama-skenario]').value.trim();
      var label = tombol.querySelector('[data-button-label]');
      tombol.disabled = true;
      if (label) {
        label.textContent = 'Menyimpan…';
      }
      App.ajax.send(urls.urlSimpanPerbandingan, 'POST', payload, { globalError: false })
        .done(function (response) {
          $q('[data-nama-skenario]').value = '';
          App.notify.success(response.message);
          tabelPerbandingan.reload();
        })
        .fail(function (xhr) {
          App.notify.error('Tidak dapat menyimpan perbandingan', App.ajax.messageFrom(xhr));
        })
        .always(function () {
          if (label) {
            label.textContent = 'Simpan untuk perbandingan';
          }
          tombol.disabled = !hasilAktif;
        });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var id = this.dataset.id;
      var row = tabelPerbandingan.find(id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('skenario "' + row.nama_skenario + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        var url = urls.urlHapusPerbandingan.replace('__ID__', encodeURIComponent(id));
        App.ajax.send(url, 'DELETE', {}, { globalError: false })
          .done(function (response) {
            App.notify.success(response.message);
            tabelPerbandingan.reload();
          })
          .fail(function (xhr) {
            App.notify.error('Tidak dapat menghapus perbandingan', App.ajax.messageFrom(xhr));
          });
      });
    });

    /* ---------- mulai ---------- */

    terapkanAktor();
    renderBkd();
    resetHasil('Pilih jabatan dan isi capaian untuk menghitung estimasi.');
    muatJabatan();
    muatStruktur();
  });
})(window.jQuery);
