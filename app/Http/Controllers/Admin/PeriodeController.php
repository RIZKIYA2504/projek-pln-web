<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use Illuminate\Http\Request;

/**
 * Periode pendaftaran + kuota (admin & superadmin, lihat routes/web.php).
 */
class PeriodeController extends Controller
{
    public function index()
    {
        $daftar = Periode::withCount([
            'pendaftarans as diterima_count' => fn ($q) => $q->where('status', 'diterima'),
            'pendaftarans as diajukan_count' => fn ($q) => $q->where('status', 'diajukan'),
        ])->orderByDesc('tanggal_buka')->get();

        return view('admin.periode.index', ['daftar' => $daftar]);
    }

    public function create()
    {
        return view('admin.periode.form', [
            'periode' => new Periode(['kuota' => 30, 'aktif' => true]),
        ]);
    }

    public function store(Request $request)
    {
        Periode::create($this->validasi($request));

        return redirect()->route('admin.periode.index')->with('success', 'Periode berhasil dibuat.');
    }

    public function edit(Periode $periode)
    {
        return view('admin.periode.form', ['periode' => $periode]);
    }

    public function update(Request $request, Periode $periode)
    {
        $periode->update($this->validasi($request, $periode));

        return redirect()->route('admin.periode.index')->with('success', 'Periode berhasil diperbarui.');
    }

    public function destroy(Periode $periode)
    {
        // Periode yang sudah punya pendaftar tidak dihapus supaya hitungan kuota tidak hilang
        if ($periode->pendaftarans()->exists()) {
            return back()->with('warning', 'Periode ini sudah memiliki pendaftar sehingga tidak bisa dihapus. Nonaktifkan saja bila tidak dipakai lagi.');
        }

        $periode->delete();

        return redirect()->route('admin.periode.index')->with('success', 'Periode dihapus.');
    }

    private function validasi(Request $request, ?Periode $periode = null): array
    {
        $diterima = $periode ? $periode->jumlahDiterima() : 0;

        $data = $request->validate([
            'nama'          => 'required|string|max:100',
            'kuota'         => ['required', 'integer', 'min:' . max(1, $diterima), 'max:1000'],
            'tanggal_buka'  => 'required|date',
            'tanggal_tutup' => [
                'required', 'date', 'after_or_equal:tanggal_buka',
                // Jendela pendaftaran lebih dari setahun hampir pasti salah ketik tahun
                function ($atribut, $nilai, $gagal) use ($request) {
                    try {
                        $buka  = \Illuminate\Support\Carbon::parse($request->input('tanggal_buka'));
                        $tutup = \Illuminate\Support\Carbon::parse($nilai);
                    } catch (\Throwable) {
                        return;
                    }

                    if ($tutup->gt($buka->copy()->addYear())) {
                        $gagal('Jendela pendaftaran lebih dari 1 tahun. Periksa kembali tahun tanggal tutup.');
                    }
                },
            ],
            'catatan'       => 'nullable|string|max:500',
        ], [
            'kuota.min'                  => $diterima > 0
                ? "Kuota tidak boleh kurang dari jumlah peserta yang sudah diterima ({$diterima})."
                : 'Kuota minimal 1.',
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.',
        ], [
            'nama'          => 'Nama periode',
            'kuota'         => 'Kuota',
            'tanggal_buka'  => 'Tanggal buka',
            'tanggal_tutup' => 'Tanggal tutup',
            'catatan'       => 'Catatan',
        ]);

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
