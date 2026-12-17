<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#e8eef5;font-family:Arial,Helvetica,sans-serif;color:#2b3445;">
  <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;">
    <div style="background:#14325c;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold;">SIMMA PLN</div>
    <div style="padding:24px;line-height:1.6;font-size:14px;">
      @yield('isi')

      @hasSection('tombol')
        <p style="margin:24px 0;">
          <a href="@yield('tombol_url')" style="background:#1565b8;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;">@yield('tombol')</a>
        </p>
      @endif

      <p>Salam,<br>SIMMA PLN</p>
      <p style="font-size:12px;color:#7a8499;">Email ini dikirim otomatis, mohon tidak membalas.</p>
    </div>
  </div>
</body>
</html>
