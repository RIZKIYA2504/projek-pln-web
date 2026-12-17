/*
 * Merapikan tabel otomatis (semua role).
 * Kolom yang seluruh isinya pendek (nomor, tanggal, angka, status/badge, tombol) diberi kelas
 * .kol-tengah supaya rata tengah, dan kolom yang isinya hanya tombol diberi .kol-aksi.
 * Kolom berisi teks panjang (nama, keterangan, alamat) tetap rata kiri.
 * Dilewati: tabel tanpa <thead>, tabel jadwal mingguan, rekap mentor, dan tabel bertanda data-tengah="off".
 */
(function () {
  'use strict';

  var BATAS_PENDEK = 18; // jumlah karakter yang masih dianggap pendek
  var POLA_ANGKA_TANGGAL = /^[\d\s.,:%\/\-\u2013\u2014+()]+$/; // 12/11/2026 - 30/11/2026, 85,5, 08:00

  function teks(el) {
    return (el.textContent || '').replace(/\s+/g, ' ').trim();
  }

  function hanyaKontrol(td) {
    if (!td.children.length) return false;

    for (var i = 0; i < td.children.length; i++) {
      var e = td.children[i];

      if (e.matches('form')) {
        if (e.querySelector('input:not([type=hidden]), select, textarea')) return false;
      } else if (!e.matches('a.btn, button, .btn, .badge, .btn-group, .dropdown, i, .fas, .far')) {
        return false;
      }
    }

    // Tidak boleh ada teks bebas di luar elemen anak
    var sisa = '';
    for (var j = 0; j < td.childNodes.length; j++) {
      if (td.childNodes[j].nodeType === 3) sisa += td.childNodes[j].nodeValue;
    }

    return sisa.replace(/\s+/g, '') === '';
  }

  function jenisSel(td) {
    if (td.querySelector('input:not([type=hidden]), select, textarea')) return 'panjang';
    if (hanyaKontrol(td)) return 'kontrol';

    var t = teks(td);
    if (t === '' || /^[\-\u2013\u2014]+$/.test(t)) return 'netral';
    if (POLA_ANGKA_TANGGAL.test(t) && t.length <= 30) return 'pendek';
    if (t.length <= BATAS_PENDEK && !td.querySelector('br')) return 'pendek';

    return 'panjang';
  }

  function rapikan(tabel) {
    if (tabel.matches('.table-minggu, .tabel-rekap, [data-tengah="off"]')) return;

    var kepala = tabel.tHead;
    var badan = tabel.tBodies[0];
    if (!kepala || !badan || kepala.rows.length !== 1) return;
    if (kepala.querySelector('[colspan], [rowspan]')) return;

    var jumlahKolom = kepala.rows[0].cells.length;
    var kolom = [];
    for (var k = 0; k < jumlahKolom; k++) kolom.push({ panjang: false, pendek: 0, kontrol: 0 });

    var baris = badan.rows;
    var batas = Math.min(baris.length, 80);

    for (var r = 0; r < batas; r++) {
      var sel = baris[r].cells;
      if (sel.length !== jumlahKolom) continue;          // baris kosong (colspan) dilewati
      if (baris[r].querySelector('[colspan]')) continue;

      for (var c = 0; c < jumlahKolom; c++) {
        var jenis = jenisSel(sel[c]);
        if (jenis === 'panjang') kolom[c].panjang = true;
        else if (jenis === 'pendek') kolom[c].pendek++;
        else if (jenis === 'kontrol') kolom[c].kontrol++;
      }
    }

    for (var i = 0; i < jumlahKolom; i++) {
      var info = kolom[i];
      if (info.panjang || (info.pendek + info.kontrol) === 0) continue;

      var semuaKontrol = info.pendek === 0;
      kepala.rows[0].cells[i].classList.add('kol-tengah');

      for (var b = 0; b < baris.length; b++) {
        if (baris[b].cells.length !== jumlahKolom) continue;
        baris[b].cells[i].classList.add('kol-tengah');
        if (semuaKontrol) baris[b].cells[i].classList.add('kol-aksi');
      }
    }
  }

  // Sel yang isinya hanya simbol "-" (data kosong) selalu rata tengah, di kolom mana pun dan di semua role.
  function tengahkanStrip(tabel) {
    var sel = tabel.querySelectorAll('tbody td');
    for (var i = 0; i < sel.length; i++) {
      if (sel[i].hasAttribute('colspan')) continue;
      if (/^[\-\u2013\u2014]+$/.test(teks(sel[i]))) sel[i].classList.add('kol-tengah');
    }
  }

  function jalankan() {
    var daftar = document.querySelectorAll('.content-wrapper table');
    for (var i = 0; i < daftar.length; i++) {
      rapikan(daftar[i]);
      tengahkanStrip(daftar[i]);
    }
  }

  window.rapikanTabel = jalankan;

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', jalankan);
  else jalankan();
})();
