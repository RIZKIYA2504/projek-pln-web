<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#e8eef5;font-family:Arial,Helvetica,sans-serif;color:#2b3445;">
  <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;">
    <div style="background:#14325c;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold;">SIMMA PLN</div>
    <div style="padding:24px;line-height:1.6;font-size:14px;">
      <p>Halo <b>{{ $pendaftaran->nama_lengkap }}</b>,</p>

      @if ($karenaKuota)
        <p>Terima kasih telah mendaftar magang di <b>PLN UID Riau &amp; Kepulauan Riau</b>. Data dan berkas Anda sudah kami terima.
          Namun, mohon maaf, pendaftaran Anda
          <b style="color:#b3261e;">BELUM DAPAT DITERIMA karena kuota peserta sudah penuh</b>.</p>

        <div style="background:#fff7e0;color:#8a5a00;border-radius:8px;padding:12px 14px;margin:12px 0;">
          {{ $pendaftaran->catatan_admin }}<br>
          Penolakan ini bukan karena kekurangan data atau berkas Anda.
        </div>

        @if ($berikutnya)
          <p>Anda dipersilakan mendaftar kembali pada <b>{{ $berikutnya->nama }}</b>,
            yang dibuka pada <b>{{ $berikutnya->tanggal_buka->format('d/m/Y') }}</b>
            dengan kuota <b>{{ $berikutnya->kuota }} peserta magang</b>.</p>
        @else
          <p>Jadwal periode berikutnya akan diumumkan. Silakan cek halaman pendaftaran secara berkala.</p>
        @endif
      @else
        <p>Terima kasih telah mendaftar magang di <b>PLN UID Riau &amp; Kepulauan Riau</b>. Setelah diverifikasi, pendaftaran Anda
          <b style="color:#b3261e;">BELUM DAPAT DITERIMA</b>.</p>

        <div style="background:#fdecea;color:#b3261e;border-radius:8px;padding:12px 14px;margin:12px 0;">
          <b>Alasan:</b><br>{{ $pendaftaran->catatan_admin }}
        </div>

        <p>Anda dapat memperbaiki data atau berkas, lalu mengajukan ulang melalui halaman pendaftaran.</p>
      @endif

      <p style="margin:24px 0;">
        <a href="{{ route('pendaftaran.index') }}" style="background:#1565b8;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;">Buka Halaman Pendaftaran</a>
      </p>
      
      <p>Salam,<br>SIMMA PLN</p>
    </div>
  </div>
</body>
</html>
