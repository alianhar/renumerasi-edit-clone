(function ($) {
  'use strict';

  $(function () {
    var batasWaktuPermintaan = 15000;
    var App = window.App;
    var root = document.querySelector('[data-remun-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var aktor = root.dataset.aktorAktif || 'dosen';
    var tarifTerpilih = null;
    var timerHitung = null;
    var urutanStruktur = 0;
    var urutanRubrik = 0;
    var urutanSimulasi = 0;
    var hasilAktif = null;

    var controlList = root.querySelector('[data-simulasi-daftar]');
    var result = root.querySelector('[data-hasil-remun]');
    var statusBkd = root.querySelector('[data-status-bkd]');
    var errorBox = root.querySelector('[data-simulasi-error]');
    var selectTarif = root.querySelector('[data-tarif-select]');
    var tombolSimpan = root.querySelector('[data-simpan-perbandingan]');
    var petunjukPilihJabatan = root.querySelector('[data-pilih-jabatan-hint]');
    var tabelPerbandingan = App.table.create('#tabel-perbandingan-remunerasi', {
      url: urls.urlPerbandingan,
      columns: [
        { data: 'nama_skenario', responsivePriority: 1, render: App.table.text },
        { data: 'tahun', responsivePriority: 7, className: 'dt-body-center whitespace-nowrap', render: App.table.text },
        { data: 'aktor', responsivePriority: 6, className: 'dt-body-center whitespace-nowrap', render: renderAktor },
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
        { data: 'status_bkd', responsivePriority: 5, className: 'dt-body-center whitespace-nowrap', render: renderStatusBkd },
        { data: 'p1_tetap_bulanan', className: 'ds-num dt-body-left', responsivePriority: 7, render: renderRupiah },
        { data: 'p2_dibayar', className: 'ds-num dt-body-left', responsivePriority: 8, render: renderRupiah },
        { data: 'total_estimasi', className: 'ds-num dt-body-left', responsivePriority: 4, render: renderRupiah },
        {
          data: 'created_at',
          responsivePriority: 9,
          className: 'dt-body-center whitespace-nowrap',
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

    function esc(value) {
      return App.table.esc(value);
    }

    function renderRupiah(nilai, type) {
      if (nilai === null || nilai === undefined) {
        return type === 'display' ? 'Belum diketahui' : -1;
      }

      return type === 'display'
        ? App.table.esc(App.format.nilai(nilai, 'Rupiah'))
        : Number(nilai);
    }

    function renderStatusBkd(nilai, type) {
      var label = {
        memenuhi: 'Memenuhi (M)',
        tidak_memenuhi: 'Tidak Memenuhi (TM)',
        belum_diketahui: 'Belum diketahui'
      }[nilai] || 'Belum diketahui';
      if (type !== 'display') {
        return label;
      }
      var tone = nilai === 'memenuhi' ? 'success' : (nilai === 'tidak_memenuhi' ? 'error' : 'warning');

      return App.table.badge(label, tone, 'whitespace-nowrap');
    }

    function renderAktor(nilai, type) {
      var label = { dosen: 'Dosen', tendik: 'Tendik' }[nilai] || nilai;
      if (type !== 'display') {
        return label;
      }
      var tone = nilai === 'dosen' ? 'primary' : (nilai === 'tendik' ? 'success' : 'neutral');

      return App.table.badge(label, tone);
    }

    function muatRubrik() {
      var requestId = ++urutanRubrik;
      tarifTerpilih = null;
      selectTarif.replaceChildren(new Option('Memuat pilihan jabatan…', ''));
      selectTarif.disabled = true;
      root.querySelector('[data-rubrik-state]').textContent = 'Memuat pilihan jabatan…';
      root.querySelector('[data-target-iki]').textContent = 'Pilihan jabatan memerlukan Grade dan nilai JV.';
      petunjukPilihJabatan.textContent = 'Memuat pilihan jabatan untuk mengaktifkan pengaturan capaian IKI…';
      resetHasil('Pilih jabatan dan isi capaian untuk menghitung estimasi.');

      $.ajax({
        url: urls.urlData,
        method: 'GET',
        dataType: 'json',
        data: { aktor: aktor },
        timeout: batasWaktuPermintaan,
        globalError: false
      }).done(function (response) {
        if (requestId !== urutanRubrik) {
          return;
        }

        var rows = response.data || [];
        selectTarif._rubrik = rows;
        selectTarif.replaceChildren(new Option(
          rows.length ? 'Pilih jabatan' : 'Jabatan belum tersedia',
          ''
        ));
        rows.forEach(function (row) {
          var option = new Option(row.nama_jabatan + ' — ' + row.grade, row.id);
          selectTarif.add(option);
        });
        selectTarif.disabled = rows.length === 0;
        root.querySelector('[data-rubrik-state]').textContent = rows.length
          ? rows.length + ' jabatan siap dihitung untuk TA ' + (response.meta.tahun || 'terpilih') + '.'
          : (response.meta.konfigurasi_lengkap
            ? 'Belum ada jabatan dengan Grade dan nilai JV lengkap.'
            : 'Lengkapi PIR pada Pengaturan Remunerasi terlebih dahulu.');
        if (!rows.length) {
          petunjukPilihJabatan.textContent = response.meta.konfigurasi_lengkap
            ? 'Lengkapi Grade dan nilai JV pada master Jabatan sebelum mengatur capaian.'
            : 'Lengkapi PIR pada Pengaturan Remunerasi sebelum memilih jabatan.';
        } else {
          petunjukPilihJabatan.textContent = 'Pilih jabatan terlebih dahulu untuk mengaktifkan pengaturan capaian IKI.';
        }
      }).fail(function (xhr) {
        if (requestId !== urutanRubrik) {
          return;
        }
        selectTarif.replaceChildren(new Option('Pilihan jabatan gagal dimuat', ''));
        root.querySelector('[data-rubrik-state]').textContent = App.ajax.messageFrom(xhr, 'Pilihan jabatan gagal dimuat.');
        petunjukPilihJabatan.textContent = 'Pilihan jabatan belum tersedia. Muat ulang halaman atau periksa koneksi.';
      });
    }

    function pilihTarif(id) {
      var row = id ? selectTarif.options[selectTarif.selectedIndex] : null;
      var daftar = selectTarif._rubrik || [];
      tarifTerpilih = row ? daftar.find(function (item) { return item.id === id; }) || null : null;
      urutanSimulasi++;
      aturKetersediaanIsian();

      root.querySelector('[data-target-iki]').textContent = tarifTerpilih
        ? 'Grade ' + tarifTerpilih.grade + ' — JV ' + App.format.angka(tarifTerpilih.nilai_jv, 4) + '.'
        : 'Pilihan jabatan memerlukan Grade dan nilai JV.';
      if (!tarifTerpilih) {
        petunjukPilihJabatan.textContent = 'Pilih jabatan terlebih dahulu untuk mengaktifkan pengaturan capaian IKI.';
      }
      resetHasil(tarifTerpilih
        ? 'Menghitung estimasi…'
        : 'Pilih jabatan dan isi capaian untuk menghitung estimasi.');

      if (tarifTerpilih) {
        jadwalkanHitung();
      }
    }

    function aturKetersediaanIsian() {
      var tersedia = Boolean(tarifTerpilih);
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
      petunjukPilihJabatan.hidden = tersedia;
    }

    function renderKontrol(item, prefix) {
      var idAttr = 'data-sim-' + prefix + '="' + esc(item.id) + '"';
      var strategyAttr = 'data-sim-strategi="' + esc(item.strategi) + '"';
      var controlKey = prefix + ':' + item.id;
      var controlId = 'sim-' + prefix + '-' + item.id;

      if (item.strategi === 'persen_skp') {
        return '<div class="flex flex-col gap-2">' +
          '<div class="flex items-center justify-between gap-3">' +
          '<label for="' + esc(controlId) + '" class="font-label text-label-md text-on-surface-variant">Realisasi SKP (%)</label>' +
          '<input id="' + esc(controlId) + '" type="number" min="0" max="100" step="1" value="0" ' + idAttr + ' ' + strategyAttr +
          ' data-sim-number class="ds-input w-24 text-right tabular-nums"></div>' +
          '<input type="range" min="0" max="100" step="1" value="0" data-sim-range-for="' + esc(controlKey) +
          '" aria-label="Geser capaian SKP" class="w-full accent-primary cursor-pointer"></div>';
      }

      if (item.strategi === 'proporsional_alpa') {
        return '<div class="flex flex-col gap-2">' +
          '<div class="flex items-center justify-between gap-3">' +
          '<label for="' + esc(controlId) + '" class="font-label text-label-md text-on-surface-variant">Jumlah alpa (hari)</label>' +
          '<input id="' + esc(controlId) + '" type="number" min="0" max="21" step="1" value="0" ' + idAttr + ' ' + strategyAttr +
          ' data-sim-number class="ds-input w-24 text-right tabular-nums"></div>' +
          '<input type="range" min="0" max="21" step="1" value="0" data-sim-range-for="' + esc(controlKey) +
          '" aria-label="Geser jumlah alpa" class="w-full accent-primary cursor-pointer"></div>';
      }

      if (item.strategi === 'tier') {
        var options = '<option value="">Belum memenuhi</option>' + item.tiers.map(function (tier) {
          var input = tier.min !== null ? tier.min : (tier.max !== null ? tier.max : 0);
          return '<option value="' + esc(input) + '" data-skor-tier="' + esc(tier.skor) + '">' + esc(tier.label) + ' — ' +
            esc(App.format.persen(tier.skor)) + '</option>';
        }).join('');
        return '<div class="flex flex-col gap-1.5">' +
          '<label for="' + esc(controlId) + '" class="font-label text-label-md text-on-surface-variant">Tingkat capaian</label>' +
          '<select id="' + esc(controlId) + '" ' + idAttr + ' ' + strategyAttr + ' class="ds-input">' + options + '</select></div>';
      }

      return '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
        '<input type="checkbox" ' + idAttr + ' ' + strategyAttr + ' class="w-5 h-5 accent-primary">' +
        '<span class="font-body text-body-md text-on-surface">Terpenuhi (' +
        esc(App.format.persen(item.bobot)) + ')</span></label>';
    }

    function renderItem(item, prefix) {
      return '<div class="p-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant flex flex-col gap-2">' +
        '<div class="flex flex-wrap items-center justify-between gap-2">' +
        '<span class="font-title text-title-md text-on-surface"><span class="ds-badge ds-badge-primary font-mono mr-1.5">' +
        esc(item.kode) + '</span>' + esc(item.klaster) + '</span>' +
        '<span class="font-mono text-body-sm text-on-surface-variant tabular-nums">Maks. ' +
        esc(App.format.angka(item.bobot, 0)) + '%</span></div>' +
        renderKontrol(item, prefix) + '</div>';
    }

    function renderStruktur(daftar) {
      daftar = daftar || [];
      if (!daftar.length) {
        controlList.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Skema IKI kategori ini belum tersedia.</p>';
        aturKetersediaanIsian();
        return;
      }

      controlList.innerHTML = daftar.map(function (klaster) {
        if (!klaster.punya_sub) {
          return renderItem(klaster, 'klaster');
        }

        var subItems = klaster.sub_iki.map(function (sub) {
          return renderItem(sub, 'sub');
        }).join('');

        return '<fieldset class="p-4 rounded-xl border border-outline-variant bg-surface-container-lowest flex flex-col gap-3">' +
          '<legend class="px-1 font-title text-title-md text-on-surface">' +
          esc(klaster.kode) + ' — ' + esc(klaster.klaster) + ' (maks. ' +
          esc(App.format.angka(klaster.bobot, 0)) + '%)</legend>' +
          '<label class="inline-flex items-center gap-3 min-h-11 cursor-pointer">' +
          '<input type="checkbox" checked data-sim-klaster-toggle="' + esc(klaster.id) + '" class="w-5 h-5 accent-primary">' +
          '<span class="font-body text-body-md text-on-surface">Aktifkan klaster ini</span></label>' +
          '<div class="flex flex-col gap-3 pl-3 border-l-2 border-primary-container" data-sim-sub-wrap="' +
          esc(klaster.id) + '">' + subItems + '</div></fieldset>';
      }).join('');
      aturKetersediaanIsian();
    }

    function loadStruktur() {
      var requestId = ++urutanStruktur;
      controlList.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat komponen IKI…</p>';
      $.ajax({
        url: urls.urlStruktur,
        method: 'GET',
        dataType: 'json',
        data: { aktor: aktor },
        timeout: batasWaktuPermintaan,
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

    function updateTabState() {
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
      return {
        aktor: aktor,
        jabatan_id: tarifTerpilih.id,
        status_bkd: statusBkd.value,
        klaster: isian.klaster,
        sub: isian.sub
      };
    }

    function tampilkanHasil(data) {
      hasilAktif = data;
      tombolSimpan.disabled = false;
      errorBox.classList.add('hidden');
      result.querySelector('[data-hasil-status]').textContent = renderStatusBkd(data.status_bkd, 'display');
      result.querySelector('[data-hasil-skp]').textContent = App.format.persen(data.skor_skp);
      result.querySelector('[data-hasil-insentif]').textContent = App.format.persen(data.skor_insentif);
      result.querySelector('[data-hasil-skor]').textContent = App.format.persen(data.total_skor);
      result.querySelector('[data-hasil-pengali]').textContent = data.faktor_pengali === null
        ? 'Ditahan'
        : Number(data.persentase_p2).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
      result.querySelector('[data-hasil-dasar]').textContent = App.format.nilai(data.jumlah_remun_100, 'Rupiah');
      result.querySelector('[data-hasil-p1]').textContent = App.format.nilai(data.p1_tetap_bulanan, 'Rupiah');
      result.querySelector('[data-hasil-p2-plafon]').textContent = App.format.nilai(data.p2_plafon, 'Rupiah');
      result.querySelector('[data-hasil-p2]').textContent = data.p2_dibayar === null
        ? 'Ditahan — status BKD belum diketahui'
        : App.format.nilai(data.p2_dibayar, 'Rupiah');
      result.querySelector('[data-hasil-total]').textContent = App.format.nilai(data.total_estimasi, 'Rupiah');
      result.querySelector('[data-label-total-estimasi]').textContent = data.status_bkd === 'belum_diketahui'
        ? 'Total jika BKD M'
        : data.status_bkd === 'tidak_memenuhi' ? 'Total saat BKD TM' : 'Total estimasi';
      result.querySelector('[data-status-pencairan]').textContent = data.status_pencairan;
    }

    function resetHasil(pesan) {
      hasilAktif = null;
      tombolSimpan.disabled = true;
      result.querySelector('[data-hasil-status]').textContent = 'Belum dihitung';
      result.querySelector('[data-label-total-estimasi]').textContent = 'Total estimasi';
      ['skp', 'insentif', 'skor', 'pengali', 'dasar', 'p1', 'p2-plafon', 'p2', 'total'].forEach(function (nama) {
        result.querySelector('[data-hasil-' + nama + ']').textContent = '–';
      });
      result.querySelector('[data-status-pencairan]').textContent = pesan;
      errorBox.classList.add('hidden');
    }

    function hitungSimulasi() {
      if (!tarifTerpilih) {
        return;
      }
      var requestId = ++urutanSimulasi;
      errorBox.classList.add('hidden');
      tombolSimpan.disabled = true;
      result.querySelector('[data-status-pencairan]').textContent = 'Menghitung estimasi…';
      App.ajax.send(urls.urlSimulasi, 'POST', payloadSimulasi(), {
        globalError: false,
        timeout: batasWaktuPermintaan
      })
        .done(function (response) {
          if (requestId !== urutanSimulasi) {
            return;
          }
          tampilkanHasil(response.data);
        })
        .fail(function (xhr) {
          if (requestId !== urutanSimulasi) {
            return;
          }
          errorBox.textContent = App.ajax.messageFrom(xhr, 'Simulasi gagal dihitung.');
          errorBox.classList.remove('hidden');
          result.querySelector('[data-status-pencairan]').textContent =
            'Estimasi belum tersedia. Periksa pesan galat, lalu coba lagi.';
        });
    }

    function jadwalkanHitung() {
      urutanSimulasi++;
      hasilAktif = null;
      tombolSimpan.disabled = true;
      window.clearTimeout(timerHitung);
      if (!tarifTerpilih) {
        resetHasil('Pilih jabatan terlebih dahulu agar estimasi dapat dihitung.');
        return;
      }
      resetHasil('Menghitung estimasi…');
      timerHitung = window.setTimeout(hitungSimulasi, 250);
    }

    root.querySelectorAll('[data-tab-aktor]').forEach(function (button) {
      button.addEventListener('click', function () {
        aktor = button.dataset.tabAktor;
        tarifTerpilih = null;
        urutanSimulasi++;
        aturKetersediaanIsian();
        updateTabState();
        muatRubrik();
        loadStruktur();
      });
    });

    $(selectTarif).on('change', function () {
      pilihTarif(selectTarif.value);
    });

    $(root).on('click', '[data-retry-struktur]', loadStruktur);

    $(root).on('click', '[data-simpan-perbandingan]', function () {
      if (!tarifTerpilih || !hasilAktif || this.disabled) {
        return;
      }

      var tombol = this;
      var payload = payloadSimulasi();
      payload.nama_skenario = root.querySelector('[data-nama-skenario]').value.trim();
      var label = tombol.querySelector('[data-button-label]');
      tombol.disabled = true;
      label.textContent = 'Menyimpan…';
      App.ajax.send(urls.urlSimpanPerbandingan, 'POST', payload, { globalError: false })
        .done(function (response) {
          root.querySelector('[data-nama-skenario]').value = '';
          App.notify.success(response.message);
          tabelPerbandingan.reload();
        })
        .fail(function (xhr) {
          App.notify.error('Tidak dapat menyimpan perbandingan', App.ajax.messageFrom(xhr));
        })
        .always(function () {
          label.textContent = 'Simpan untuk perbandingan';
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

    $(root).on('input change', '[data-simulasi-daftar] input, [data-simulasi-daftar] select, [data-status-bkd]', function () {
      var input = this;
      if (input.matches('[data-sim-number]')) {
        var key = input.dataset.simKlaster ? 'klaster:' + input.dataset.simKlaster : 'sub:' + input.dataset.simSub;
        root.querySelectorAll('[data-sim-range-for]').forEach(function (range) {
          if (range.dataset.simRangeFor === key) {
            range.value = input.value;
          }
        });
      } else if (input.matches('[data-sim-range-for]')) {
        var rangeKey = input.dataset.simRangeFor.split(':');
        var selector = rangeKey[0] === 'klaster' ? '[data-sim-klaster]' : '[data-sim-sub]';
        root.querySelectorAll(selector).forEach(function (number) {
          var id = rangeKey[0] === 'klaster' ? number.dataset.simKlaster : number.dataset.simSub;
          if (id === rangeKey[1]) {
            number.value = input.value;
          }
        });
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
        if (input.type === 'checkbox') {
          input.checked = maksimal;
        } else if (input.tagName === 'SELECT') {
          var bestIndex = 0;
          Array.prototype.forEach.call(input.options, function (option, index) {
            if (Number(option.dataset.skorTier || 0) > Number(input.options[bestIndex].dataset.skorTier || 0)) {
              bestIndex = index;
            }
          });
          input.selectedIndex = maksimal ? bestIndex : 0;
        } else {
          input.value = maksimal ? input.max : input.min;
        }
      });
      root.querySelectorAll('[data-sim-range-for]').forEach(function (range) {
        range.value = maksimal ? range.max : range.min;
      });
      root.querySelectorAll('[data-sim-klaster-toggle]').forEach(function (toggle) {
        toggle.dispatchEvent(new Event('change', { bubbles: true }));
      });
      jadwalkanHitung();
    });

    updateTabState();
    muatRubrik();
    loadStruktur();
  });
})(window.jQuery);
