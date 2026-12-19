/**
 * App.format — format angka Indonesia (titik ribuan, koma desimal) dan penguraian isian pengguna.
 *
 * Aturan penguraian isian (parseInput), agar "3,5" dan "200.269.125.000" sama-sama benar:
 *  - ada koma            -> koma = desimal, titik = ribuan   ("1.250,5" -> 1250.5)
 *  - tanpa koma, pola ribuan murni (1-3 digit lalu kelompok .ddd) -> titik = ribuan ("1.500.000" -> 1500000)
 *  - selain itu          -> titik = desimal                  ("3.5" -> 3.5)
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});
  var THOUSANDS = /^\d{1,3}(\.\d{3})+$/;
  var formatters = Object.create(null);

  function getFormatter(maxDecimals) {
    var d = maxDecimals === undefined ? 4 : maxDecimals;
    var key = String(d);
    if (!formatters[key]) {
      formatters[key] = new Intl.NumberFormat('id-ID', { maximumFractionDigits: d });
    }
    return formatters[key];
  }

  function toNumber(value) {
    if (value === null || value === undefined || value === '') {
      return null;
    }
    var n = Number(value);
    return isNaN(n) ? null : n;
  }

  /** 200269125000 -> "200.269.125.000"; 3.5 -> "3,5"; kosong -> "–". */
  function angka(value, maxDecimals) {
    var n = toNumber(value);
    if (n === null) {
      return '–';
    }
    return getFormatter(maxDecimals).format(n);
  }

  /** Angka + satuan yang enak dibaca: "Rp 200.269.125.000", "15%", "6 Bulan". */
  function nilai(value, namaSatuan) {
    var n = toNumber(value);
    if (n === null) {
      return '–';
    }
    var teks = angka(n);
    var satuan = namaSatuan || '';
    if (satuan.indexOf('%') !== -1) {
      return teks + '%';
    }
    if (/^rupiah/i.test(satuan)) {
      return 'Rp ' + teks;
    }
    return satuan ? teks + ' ' + satuan : teks;
  }

  /** Capaian: 81.25 -> "81,25%"; null -> "–". */
  function persen(value) {
    var n = toNumber(value);
    return n === null ? '–' : angka(n, 2) + '%';
  }

  /** Isian pengguna -> string angka baku untuk dikirim ("" bila kosong, teks asli bila bukan angka). */
  function parseInput(text) {
    var t = String(text === null || text === undefined ? '' : text).trim().replace(/\s+/g, '');
    if (t === '') {
      return '';
    }
    if (t.indexOf(',') !== -1) {
      t = t.replace(/\./g, '').replace(',', '.');
    } else if (THOUSANDS.test(t)) {
      t = t.replace(/\./g, '');
    }
    return isNaN(Number(t)) ? String(text).trim() : t;
  }

  /** Nilai mentah dari server ("200269125000.0000") -> teks untuk kolom isian ("200.269.125.000"). */
  function fromRaw(raw) {
    var n = toNumber(raw);
    return n === null ? '' : angka(n);
  }

  App.format = { angka: angka, nilai: nilai, persen: persen, parseInput: parseInput, fromRaw: fromRaw };
})();
