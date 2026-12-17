<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#e8eef5;font-family:Arial,Helvetica,sans-serif;color:#2b3445;">
  <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;">
    <div style="background:#14325c;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold;">SIMMA PLN</div>
    <div style="padding:24px;line-height:1.6;font-size:14px;">
      <p>Halo <b>{{ $pendaftaran->nama_lengkap }}</b>,</p>
      <p>Selamat! Pendaftaran magang Anda di <b>PLN UID Riau &amp; Kepulauan Riau</b> telah <b style="color:#1e6b34;">DITERIMA</b>.</p>

      <table style="font-size:14px;margin:12px 0;">
        <tr><td style="padding:2px 12px 2px 0;color:#6b7686;">Sekolah / Kampus</td><td>{{ $pendaftaran->institusi }}</td></tr>
        <tr><td style="padding:2px 12px 2px 0;color:#6b7686;">Periode</td>
            <td>{{ $pendaftaran->tanggal_mulai->format('d-m-Y') }} s/d {{ $pendaftaran->tanggal_selesai->format('d-m-Y') }}</td></tr>
      </table>

      @if ($pendaftaran->catatan_admin)
        <p><b>Catatan dari admin:</b><br>{{ $pendaftaran->catatan_admin }}</p>
      @endif

      <p>Silakan login untuk mengakses absensi, logbook, kartu akses, dan fitur magang lainnya.</p>
      <p style="margin:24px 0;">
        <a href="{{ route('login') }}" style="background:#1565b8;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;">Login ke SIMMA PLN</a>
      </p>
      <p>Salam,<br>SIMMA PLN</p>
    </div>
  </div>
</body>
</html>
