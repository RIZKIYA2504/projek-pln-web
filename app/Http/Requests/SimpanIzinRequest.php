<?php

namespace App\Http\Requests;

use App\Support\AturanUnggah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi pengajuan izin / sakit oleh peserta magang. */
class SimpanIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses dijaga middleware route (check_role)
    }

    public function rules(): array
    {
        return [
            'jenis'         => ['required', 'in:izin,sakit'],
            'tanggal_mulai' => ['required', 'date'],
            // Izin hanya satu hari (tanggal selesai tidak diisi); sakit boleh beberapa hari
            'tanggal_selesai' => [
                Rule::requiredIf($this->input('jenis') === 'sakit'),
                'nullable', 'date', 'after_or_equal:tanggal_mulai',
            ],
            'keterangan'    => ['required', 'string', 'max:1000'],
            'bukti'         => AturanUnggah::buktiIzin(),
        ];
    }

    public function withValidator($validator): void
    {
        AturanUnggah::periksaUnggahan($validator, 'bukti');
    }

    public function messages(): array
    {
        return [
            'tanggal_selesai.required' => 'Tanggal selesai sakit wajib diisi.',
            'bukti.required' => 'Bukti pendukung wajib diunggah.',
            'bukti.file'     => 'Bukti pendukung harus berupa berkas.',
            'bukti.mimes'    => 'Format bukti harus JPG, PNG, atau PDF.',
            'bukti.max'      => 'Ukuran bukti melebihi 10 MB.',
        ];
    }
}
