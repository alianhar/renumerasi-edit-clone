(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-bkd-page]');
    if (!root) {
      return;
    }

    var modal = document.getElementById('modal-bkd');
    var form = modal.querySelector('[data-form-bkd]');
    var selectPegawai = form.querySelector('[name="profile_pegawai_id"]');
    var ambang = bacaAmbang();

    var list = App.table.create('#tabel-bkd', {
      url: root.dataset.urlData,
      columns: [
        { data: 'nama_pegawai', responsivePriority: 1, render: App.table.text },
        { data: 'nip', responsivePriority: 6, render: App.table.text },
        {
          data: 'semester',
          responsivePriority: 2,
          render: function (value, type) {
            var label = 'Semester ' + value;
            return type === 'display' ? App.table.esc(label) : label;
          }
        },
        {
          data: 'klasifikasi_label',
          responsivePriority: 3,
          render: function (label, type, row) {
            if (type !== 'display') {
              return label;
            }
            var badge = row.klasifikasi_dosen === 'dosen_tugas_tambahan' ? 'ds-badge-warning' : 'ds-badge-primary';
            return '<span class="ds-badge ' + badge + '">' + App.table.esc(label) + '</span>';
          }
        },
        { data: 'sks_pendidikan', className: 'ds-num dt-body-left', responsivePriority: 7, render: renderSks },
        { data: 'sks_penelitian', className: 'ds-num dt-body-left', responsivePriority: 8, render: renderSks },
        { data: 'sks_pkm', className: 'ds-num dt-body-left', responsivePriority: 9, render: renderSks },
        { data: 'sks_penunjang', className: 'ds-num dt-body-left', responsivePriority: 10, render: renderSks },
        { data: 'total_sks', className: 'ds-num dt-body-left', responsivePriority: 4, render: renderSks },
        {
          data: 'status_label',
          responsivePriority: 2,
          render: function (label, type, row) {
            if (type !== 'display') {
              return label;
            }
            var badge = row.status === 'memenuhi' ? 'ds-badge-success' : 'ds-badge-error';
            return '<span class="ds-badge ' + badge + '">' + App.table.esc(label) + '</span>';
          }
        },
        {
          data: 'id',
          orderable: false,
          searchable: false,
          responsivePriority: 1,
          render: function (id) {
            return App.table.actions(id, ['edit']);
          }
        }
      ]
    });

    function bacaAmbang() {
      try {
        return JSON.parse(root.dataset.ambang || 'null');
      } catch (e) {
        return null;
      }
    }

    function renderSks(value, type) {
      if (type !== 'display') {
        return Number(value);
      }

      return App.table.esc(App.format.angka(value, 2));
    }

    function itemUrl(id) {
      return root.dataset.urlItem.replace('__ID__', encodeURIComponent(id));
    }

    // Hitung dalam satuan 1/100 SKS, sama seperti BkdService::hitungStatus, agar tidak ada selisih pembulatan.
    function keSeratus(value) {
      var angka = parseFloat(String(value === undefined || value === null ? '' : value).replace(',', '.'));
      return isNaN(angka) ? 0 : Math.round(angka * 100);
    }

    function formatSks(seratus) {
      return App.format.angka(seratus / 100, 2);
    }

    function perbaruiPratinjau() {
      var preview = form.querySelector('[data-bkd-preview]');
      var badge = preview.querySelector('[data-bkd-preview-status]');
      var totalEl = preview.querySelector('[data-bkd-preview-total]');
      var daftarCek = preview.querySelector('[data-bkd-preview-cek]');

      var nilai = {
        pendidikan: keSeratus(form.elements.namedItem('sks_pendidikan').value),
        penelitian: keSeratus(form.elements.namedItem('sks_penelitian').value),
        pkm: keSeratus(form.elements.namedItem('sks_pkm').value),
        penunjang: keSeratus(form.elements.namedItem('sks_penunjang').value)
      };
      var total = nilai.pendidikan + nilai.penelitian + nilai.pkm + nilai.penunjang;
      totalEl.textContent = formatSks(total);
      daftarCek.replaceChildren();

      if (!ambang) {
        badge.className = 'ds-badge ds-badge-neutral';
        badge.textContent = 'Ambang belum diatur';
        return;
      }

      var min = keSeratus(ambang.bkd_min_total_sks);
      var max = keSeratus(ambang.bkd_max_total_sks);
      var cek = [
        { label: 'Total ' + formatSks(min) + '–' + formatSks(max) + ' SKS', lulus: total >= min && total <= max },
        { label: 'Pendidikan min. ' + formatSks(keSeratus(ambang.bkd_min_pendidikan_sks)), lulus: nilai.pendidikan >= keSeratus(ambang.bkd_min_pendidikan_sks) },
        { label: 'Penelitian min. ' + formatSks(keSeratus(ambang.bkd_min_penelitian_sks)), lulus: nilai.penelitian >= keSeratus(ambang.bkd_min_penelitian_sks) },
        { label: 'Pengabdian min. ' + formatSks(keSeratus(ambang.bkd_min_pkm_sks)), lulus: nilai.pkm >= keSeratus(ambang.bkd_min_pkm_sks) },
        { label: 'Penunjang min. ' + formatSks(keSeratus(ambang.bkd_min_penunjang_sks)), lulus: nilai.penunjang >= keSeratus(ambang.bkd_min_penunjang_sks) }
      ];

      if (form.elements.namedItem('klasifikasi_dosen').value === 'dosen_murni') {
        var minDikLit = keSeratus(ambang.bkd_dm_min_dik_lit_sks);
        cek.push({
          label: 'DM: Pendidikan + Penelitian min. ' + formatSks(minDikLit),
          lulus: nilai.pendidikan + nilai.penelitian >= minDikLit
        });
      }

      cek.forEach(function (item) {
        var li = document.createElement('li');
        li.className = 'flex items-center gap-2 ' + (item.lulus ? 'text-success' : 'text-error');
        li.textContent = (item.lulus ? '✓ ' : '✗ ') + item.label;
        daftarCek.append(li);
      });

      var semuaLulus = cek.every(function (item) { return item.lulus; });
      badge.className = 'ds-badge ' + (semuaLulus ? 'ds-badge-success' : 'ds-badge-error');
      badge.textContent = semuaLulus ? 'Memenuhi (M)' : 'Tidak Memenuhi (TM)';
    }

    $.ajax({
      url: root.dataset.urlPegawai,
      method: 'GET',
      dataType: 'json',
      globalError: false
    }).done(function (response) {
      var rows = response.data || [];
      selectPegawai.replaceChildren(new Option(rows.length ? 'Pilih dosen' : 'Belum ada profil dosen', ''));
      rows.forEach(function (row) {
        selectPegawai.add(new Option(row.nama + ' — ' + row.nip, row.id));
      });
      selectPegawai.disabled = rows.length === 0;
    }).fail(function (xhr) {
      selectPegawai.replaceChildren(new Option('Daftar dosen gagal dimuat', ''));
      selectPegawai.disabled = true;
      App.notify.error('Daftar dosen gagal dimuat', App.ajax.messageFrom(xhr));
    });

    $(form).on('input change', '[data-bkd-sks], [name="klasifikasi_dosen"]', perbaruiPratinjau);

    $(root).on('click', '[data-action="create-bkd"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      perbaruiPratinjau();
      App.modal.open(modal, { title: 'Tambah Catatan BKD', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }

      App.form.reset(form);
      App.form.fill(form, row);
      form.elements.namedItem('profile_pegawai_id').value = row.profile_pegawai_id;
      form.elements.namedItem('klasifikasi_dosen').value = row.klasifikasi_dosen;
      form.elements.namedItem('updated_at').value = row.updated_at;
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      perbaruiPratinjau();
      App.modal.open(modal, { title: 'Ubah Catatan BKD: ' + row.nama_pegawai, trigger: this });
    });

    $(form).on('submit', function (event) {
      event.preventDefault();
      var editing = form.dataset.mode === 'edit';

      App.form.submit(form, {
        url: editing ? itemUrl(form.dataset.id) : root.dataset.urlStore,
        method: editing ? 'PUT' : 'POST'
      }).then(function (response) {
        return App.modal.close(modal, { force: true }).then(function () {
          App.notify.success(response.message);
          list.reload();
        });
      }).catch(function (xhr) {
        if (xhr && (xhr.status === 409 || xhr.status === 404)) {
          App.modal.close(modal, { force: true });
          list.reload();
        }
      });
    });
  });
})(window.jQuery);
