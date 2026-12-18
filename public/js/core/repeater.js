/**
 * Daftar isian yang bisa ditambah/dihapus barisnya (mis. dokumen bukti). Markup:
 *   <div data-repeater>
 *     <div data-repeater-list> ...baris <div data-repeater-row> berisi input name="x[]" dan [data-repeater-remove]... </div>
 *     <template data-repeater-template> ...satu baris kosong... </template>
 *     <button type="button" data-repeater-add>Tambah</button>
 *   </div>
 * Baris yang dikosongkan dibuang oleh server (SimpanIkuRequest::prepareForValidation).
 */
(function () {
  'use strict';

  function addRow(box) {
    var list = box.querySelector('[data-repeater-list]');
    var template = box.querySelector('[data-repeater-template]');
    list.appendChild(template.content.cloneNode(true));

    var inputs = list.querySelectorAll('[data-repeater-row] input');
    if (inputs.length) {
      inputs[inputs.length - 1].focus();
    }
    box.dispatchEvent(new Event('input', { bubbles: true }));
  }

  document.addEventListener('click', function (event) {
    var add = event.target.closest('[data-repeater-add]');
    if (add) {
      addRow(add.closest('[data-repeater]'));
      return;
    }

    var remove = event.target.closest('[data-repeater-remove]');
    if (remove) {
      var box = remove.closest('[data-repeater]');
      remove.closest('[data-repeater-row]').remove();
      box.dispatchEvent(new Event('input', { bubbles: true }));
    }
  });
})();
