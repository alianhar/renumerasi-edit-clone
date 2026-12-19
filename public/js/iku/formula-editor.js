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

  // Penanda posisi kursor di dalam template TeX (dibuang saat disisipkan).
  var KURSOR = '\u0001';

  var PALET_MATEMATIKA = [
    {
      nama: 'Struktur',
      simbol: [
        { label: 'a/b', judul: 'Pecahan', tex: '\\frac{' + KURSOR + '}{}' },
        { label: 'xⁿ', judul: 'Pangkat', tex: '^{' + KURSOR + '}' },
        { label: 'xₙ', judul: 'Indeks bawah', tex: '_{' + KURSOR + '}' },
        { label: '√x', judul: 'Akar kuadrat', tex: '\\sqrt{' + KURSOR + '}' },
        { label: '( )', judul: 'Kurung', tex: '\\left(' + KURSOR + '\\right)' }
      ]
    },
    {
      nama: 'Jumlah & limit',
      simbol: [
        { label: 'Σ', judul: 'Sigma (penjumlahan)', tex: '\\sum_{' + KURSOR + '}^{}' },
        { label: '∏', judul: 'Produk', tex: '\\prod_{' + KURSOR + '}^{}' },
        { label: '∫', judul: 'Integral', tex: '\\int_{' + KURSOR + '}^{}' },
        { label: 'lim', judul: 'Limit', tex: '\\lim_{x \\to ' + KURSOR + '}' },
        { label: '∞', judul: 'Tak hingga', tex: '\\infty' },
        { label: 'Δ', judul: 'Delta', tex: '\\Delta' }
      ]
    },
    {
      nama: 'Fungsi & operator',
      simbol: [
        { label: 'log', judul: 'Logaritma', tex: '\\log_{' + KURSOR + '}()' },
        { label: 'ln', judul: 'Logaritma natural', tex: '\\ln(' + KURSOR + ')' },
        { label: 'sin', judul: 'Sinus', tex: '\\sin(' + KURSOR + ')' },
        { label: 'cos', judul: 'Kosinus', tex: '\\cos(' + KURSOR + ')' },
        { label: 'tan', judul: 'Tangen', tex: '\\tan(' + KURSOR + ')' },
        { label: '±', judul: 'Plus minus', tex: '\\pm' },
        { label: '×', judul: 'Kali', tex: '\\times' },
        { label: '÷', judul: 'Bagi', tex: '\\div' }
      ]
    },
    {
      nama: 'Relasi',
      simbol: [
        { label: '≤', judul: 'Kurang dari atau sama dengan', tex: '\\le' },
        { label: '≥', judul: 'Lebih dari atau sama dengan', tex: '\\ge' },
        { label: '≠', judul: 'Tidak sama dengan', tex: '\\ne' },
        { label: '≈', judul: 'Kira-kira sama dengan', tex: '\\approx' },
        { label: '→', judul: 'Panah kanan', tex: '\\to' }
      ]
    },
    {
      nama: 'Huruf Yunani',
      simbol: [
        { label: 'α', judul: 'Alpha', tex: '\\alpha' },
        { label: 'β', judul: 'Beta', tex: '\\beta' },
        { label: 'γ', judul: 'Gamma', tex: '\\gamma' },
        { label: 'δ', judul: 'Delta kecil', tex: '\\delta' },
        { label: 'θ', judul: 'Theta', tex: '\\theta' },
        { label: 'λ', judul: 'Lambda', tex: '\\lambda' },
        { label: 'μ', judul: 'Mu', tex: '\\mu' },
        { label: 'π', judul: 'Pi', tex: '\\pi' },
        { label: 'ρ', judul: 'Rho', tex: '\\rho' },
        { label: 'σ', judul: 'Sigma kecil', tex: '\\sigma' },
        { label: 'φ', judul: 'Phi', tex: '\\phi' },
        { label: 'ω', judul: 'Omega kecil', tex: '\\omega' }
      ]
    }
  ];

  function sisipkanTeks(area, tex) {
    var posisiKursor = tex.indexOf(KURSOR);
    var teks = posisiKursor === -1 ? tex : tex.replace(KURSOR, '');
    if (posisiKursor === -1) {
      posisiKursor = teks.length;
    }
    var awal = typeof area.selectionStart === 'number' ? area.selectionStart : area.value.length;
    var akhir = typeof area.selectionEnd === 'number' ? area.selectionEnd : awal;
    area.value = area.value.slice(0, awal) + teks + area.value.slice(akhir);
    var posisi = awal + posisiKursor;
    area.focus();
    if (typeof area.setSelectionRange === 'function') {
      area.setSelectionRange(posisi, posisi);
    }
    area.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function buatPalet() {
    var palet = document.createElement('div');
    palet.className = 'ds-math-palette';
    var judul = document.createElement('p');
    judul.className = 'ds-math-palette__judul';
    judul.textContent = 'Simbol matematika — klik untuk menyisipkan ke rumus';
    palet.appendChild(judul);

    PALET_MATEMATIKA.forEach(function (grup) {
      var baris = document.createElement('div');
      baris.className = 'ds-math-palette__grup';
      var nama = document.createElement('span');
      nama.className = 'ds-math-palette__nama';
      nama.textContent = grup.nama;
      var tombol = document.createElement('div');
      tombol.className = 'ds-math-palette__tombol';
      grup.simbol.forEach(function (item) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ds-math-palette__btn';
        btn.textContent = item.label;
        btn.title = item.judul;
        btn.setAttribute('aria-label', 'Sisipkan ' + item.judul);
        btn.dataset.mathTex = item.tex;
        tombol.appendChild(btn);
      });
      baris.appendChild(nama);
      baris.appendChild(tombol);
      palet.appendChild(baris);
    });

    return palet;
  }

  function perkuatFormMath() {
    Array.prototype.forEach.call(document.querySelectorAll('.ck-math-form:not(.ds-math-enhanced)'), function (formMath) {
      formMath.classList.add('ds-math-enhanced');
      var palet = buatPalet();
      formMath.insertBefore(palet, formMath.firstChild);

      palet.addEventListener('mousedown', function (event) {
        if (event.target.closest('[data-math-tex]')) {
          event.preventDefault();
        }
      });
      palet.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-math-tex]');
        if (!btn) {
          return;
        }
        var area = formMath.querySelector('textarea');
        if (area) {
          sisipkanTeks(area, btn.dataset.mathTex);
        }
      });
    });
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

      // Tambahkan palet simbol saat dialog rumus CKEditor dibuat; elemen form dipakai ulang saat dibuka lagi.
      perkuatFormMath();
      if (!document.querySelector('.ck-math-form.ds-math-enhanced')) {
        var pengamatMath = new MutationObserver(function () {
          perkuatFormMath();
          if (document.querySelector('.ck-math-form.ds-math-enhanced')) {
            pengamatMath.disconnect();
          }
        });
        pengamatMath.observe(document.body, {
          childList: true,
          subtree: true
        });
      }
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
