@if (session('success'))
  <div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
  </div>
@endif
@if (session('error'))
  <div class="alert alert-danger alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
  </div>
@endif
@if ($errors->any())
  <div class="alert alert-danger">
    <b>Periksa kembali isian Anda:</b>
    <ul class="mb-0 pl-3">
      @foreach ($errors->all() as $pesanError)
        <li>{{ $pesanError }}</li>
      @endforeach
    </ul>
  </div>
@endif
