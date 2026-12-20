(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-app-setting-page]');
    if (!root) {
      return;
    }

    var modal = document.getElementById('modal-app-setting');
    var form = modal.querySelector('[data-form-app-setting]');

    root.addEventListener('click', function (event) {
      var trigger = event.target.closest('[data-action="edit-setting"]');
      if (!trigger) {
        return;
      }
      App.form.reset(form);
      form.querySelector('[name="updated_at"]').value = root.dataset.updatedAt;
      App.modal.open(modal, { title: 'Ubah Pengaturan Remunerasi', trigger: trigger });
    });

    $(form).on('submit', function (event) {
      event.preventDefault();
      App.form.submit(form, { url: root.dataset.urlItem, method: 'PUT' })
        .then(function (response) {
          return App.modal.close(modal, { force: true }).then(function () {
            root.querySelectorAll('[data-current-setting]').forEach(function (item) {
              var field = item.dataset.currentSetting;
              var value = response.data[field];
              item.textContent = field === 'pir'
                ? (value === null ? 'Belum diatur' : App.format.angka(value, 4))
                : field === 'p2_plafon_persen'
                  ? App.format.persen(value)
                  : App.format.angka(value, 2) + ' SKS';
            });
            form.querySelector('[name="updated_at"]').value = response.data.updated_at;
            root.dataset.updatedAt = response.data.updated_at;
            App.notify.success(response.message);
          });
        })
        .catch(function (xhr) {
          if (xhr && (xhr.status === 409 || xhr.status === 404)) {
            App.modal.close(modal, { force: true });
          }
        });
    });
  });
})(window.jQuery);
