{{--
  Pop-up pengumuman di layar. Dipakai di halaman pendaftar dan dashboard anak magang.
  Parameter: $daftar = pengumuman aktif yang BELUM ditandai "Mengerti" oleh pengguna yang sedang login.
  Tombol "Mengerti" dicatat per pengguna di server (tabel pengumuman_dibaca), jadi pengguna lain tetap melihatnya
  dan pengumuman yang belum dibaca juga muncul sebagai pengingat di lonceng. Bila admin mengubah isinya, muncul lagi.
--}}
@php $daftar = collect($daftar ?? []); @endphp
@if ($daftar->isNotEmpty())
<style>
  .pgm-item { border-left: 4px solid #1565a8; background: #f6f9fd; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; }
  .pgm-item:last-child { margin-bottom: 0; }
  .pgm-item.pgm-danger { border-left-color: #c62828; background: #fff4f3; }
  .pgm-item.pgm-success { border-left-color: #1e9e55; background: #f0faf4; }
  .pgm-item .pgm-judul { font-weight: 700; color: #14325c; }
  .pgm-item .pgm-tgl { font-size: 12px; color: #6b7a90; }
  .pgm-item .pgm-isi { margin-top: 4px; font-size: 13px; color: #35465a; }
</style>

<div class="modal fade" id="modalPengumuman" tabindex="-1" role="dialog" aria-labelledby="judulPengumuman" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="judulPengumuman"><i class="fas fa-bullhorn text-primary mr-2"></i>Pengumuman</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        @foreach ($daftar as $u)
          <div class="pgm-item pgm-{{ $u->jenisKelas() }}" data-id="{{ $u->id }}">
            <div class="pgm-judul"><i class="{{ $u->jenisIkon() }} mr-1"></i>{{ $u->judul }}</div>
            @if (($kunciPopup ?? null) !== 'magang')
              <div class="pgm-tgl">{{ $u->created_at->format('d/m/Y') }}</div>
            @endif
            <div class="pgm-isi">{!! nl2br(e($u->isi)) !!}</div>
          </div>
        @endforeach
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary" id="btnPengumumanMengerti"><i class="fas fa-check mr-1"></i> Mengerti</button>
      </div>
    </div>
  </div>
</div>

<script>
  // jQuery & Bootstrap dimuat di akhir halaman, jadi tunggu semuanya siap
  window.addEventListener('load', function () {
    if (!window.jQuery || !jQuery.fn.modal) return;

    jQuery('#btnPengumumanMengerti').on('click', function () {
      var tombol = this;
      var data = new FormData();
      data.append('_token', '{{ csrf_token() }}');
      document.querySelectorAll('#modalPengumuman .pgm-item').forEach(function (el) { data.append('ids[]', el.dataset.id); });
      tombol.disabled = true;

      fetch('{{ route('pengumuman.mengerti') }}', { method: 'POST', body: data, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function () {
          // Muat ulang supaya pengingat di lonceng ikut hilang
          jQuery('#modalPengumuman').one('hidden.bs.modal', function () { window.location.reload(); }).modal('hide');
        })
        .catch(function () { tombol.disabled = false; });
    });

    jQuery('#modalPengumuman').modal('show');
  });
</script>
@endif
