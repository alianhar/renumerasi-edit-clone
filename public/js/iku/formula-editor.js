/**
 * Editor CKEditor 5 + plugin rumus matematika (KaTeX) untuk field formula_perhitungan di form IKU.
 * Data editor disinkronkan ke <textarea name="formula_perhitungan"> agar App.form tetap mengirim HTML-nya.
 */
(function () {
  'use strict';

  function teksKeHtml(teks) {
    var div = document.createElement('div');
    div.textContent = teks;
    return div.innerHTML.replace(/\r?\n/g, '<br>');
  }

  function mulai() {
    var form = document.querySelector('[data-form-iku]');
    var textarea = document.getElementById('formula_perhitungan');
    if (!form || !textarea || form.dataset.formulaEditorMulai === '1') {
      return;
    }
    if (!window.CKEDITOR || !window.CKEDITOR_MATH || !window.katex) {
      return;
    }
    form.dataset.formulaEditorMulai = '1';

    // Plugin math belum menyediakan terjemahan Indonesia; lengkapi label yang tampil di toolbar/dialog.
    var terjemahan = window.CKEDITOR_TRANSLATIONS && window.CKEDITOR_TRANSLATIONS.id;
    if (terjemahan && terjemahan.dictionary) {
      Object.assign(terjemahan.dictionary, {
        'Insert math': 'Sisipkan rumus matematika',
        'Math': 'Rumus matematika',
        'Display mode': 'Tampilan blok',
        'Equation in TeX format': 'Rumus dalam format TeX',
        'Equation preview': 'Pratinjau rumus',
        'Insert equation in TeX format.': 'Tulis rumus dalam format TeX.'
      });
    }

    // Data lama berupa teks biasa (belum HTML) diubah aman menjadi paragraf/baris agar tidak hilang saat diedit.
    if (textarea.value.trim() !== '' && !/<(p|br|span|strong|em|ul|ol|li)\b/i.test(textarea.value)) {
      textarea.value = teksKeHtml(textarea.value);
    }

    window.CKEDITOR.ClassicEditor.create(textarea, {
      licenseKey: 'GPL',
      language: 'id',
      placeholder: 'Contoh: Capaian = (Realisasi / Target) × 100%',
      plugins: [
        window.CKEDITOR.Essentials,
        window.CKEDITOR.Paragraph,
        window.CKEDITOR.Autoformat,
        window.CKEDITOR.Bold,
        window.CKEDITOR.Italic,
        window.CKEDITOR.List,
        window.CKEDITOR.Undo,
        window.CKEDITOR_MATH.Math,
        window.CKEDITOR_MATH.AutoformatMath
      ],
      toolbar: ['undo', 'redo', '|', 'bold', 'italic', '|', 'bulletedList', 'numberedList', '|', 'math'],
      math: {
        engine: 'katex',
        outputType: 'span',
        forceOutputType: true,
        enablePreview: true
      }
    }).then(function (editor) {
      var editorEl = editor.ui.view.element;
      editorEl.classList.add('ds-formula-editor');

      editor.model.document.on('change:data', function () {
        textarea.value = editor.getData();
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
      });

      // Pastikan nilai terbaru sudah masuk ke textarea sebelum handler submit App.form membaca form.
      form.addEventListener('submit', function () {
        textarea.value = editor.getData();
      }, true);

      var perbaruiInvalid = function () {
        editorEl.classList.toggle('ds-formula-invalid', textarea.getAttribute('aria-invalid') === 'true');
      };
      new MutationObserver(perbaruiInvalid).observe(textarea, {
        attributes: true,
        attributeFilter: ['aria-invalid']
      });
      perbaruiInvalid();
    }).catch(function () {
      // Bila CKEditor gagal dimuat, textarea biasa tetap bisa dipakai.
      delete form.dataset.formulaEditorMulai;
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
  } else {
    mulai();
  }
  window.addEventListener('load', mulai);
  window.addEventListener('pageshow', mulai);
})();
