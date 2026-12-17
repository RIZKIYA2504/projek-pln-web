<?php

namespace App\Http\Requests;

use App\Models\Pendaftaran;
use App\Support\AturanUnggah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi biodata (foto, nama, email, dan kontak peserta magang yang sudah diterima). */
class UpdateBiodataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Rapikan input agar " Budi " / "BUDI@Gmail.com " tidak lolos sebagai data berbeda. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /** Data pendaftaran peserta magang yang sudah diterima (sumber no. HP dan alamat), atau null. */
    public function kontak(): ?Pendaftaran
    {
        $user = $this->user();

        return $user->role === 'magang'
            ? Pendaftaran::where('user_id', $user->id)->where('status', 'diterima')->first()
            : null;
    }

    public function emailBerubah(): bool
    {
        return $this->input('email') !== strtolower($this->user()->email);
    }

    public function rules(): array
    {
        $user = $this->user();

        $rules = [
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:50', Rule::unique('users', 'email')->ignore($user->id)],
            // Mengubah email wajib disertai password saat ini
            'current_password' => [Rule::requiredIf($this->emailBerubah()), 'nullable', 'current_password'],
            'foto'             => AturanUnggah::fotoProfil(),
            'hapus_foto'       => ['nullable', 'boolean'],
        ];

        if ($this->kontak()) {
            $rules['no_hp']  = ['required', 'regex:/^[0-9+\-\s]{8,20}$/'];
            $rules['alamat'] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'                     => 'Nama wajib diisi.',
            'name.max'                          => 'Nama maksimal 255 karakter.',
            'email.required'                    => 'Email wajib diisi.',
            'email.email'                       => 'Format email tidak valid.',
            'email.max'                         => 'Email maksimal 50 karakter.',
            'email.unique'                      => 'Email sudah dipakai akun lain.',
            'current_password.required'         => 'Masukkan password saat ini untuk mengubah email.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'foto.image'                        => 'Foto profil harus berupa gambar.',
            'foto.mimes'                        => 'Foto profil harus berformat JPG, PNG, atau WEBP.',
            'foto.max'                          => 'Foto profil maksimal 2 MB.',
            'foto.uploaded'                     => 'Foto profil gagal diunggah (cek ukuran maksimal 2 MB).',
            'no_hp.required'                    => 'Nomor HP wajib diisi.',
            'no_hp.regex'                       => 'Nomor HP tidak valid (8-20 karakter: angka, +, -, spasi).',
            'alamat.required'                   => 'Alamat wajib diisi.',
            'alamat.max'                        => 'Alamat maksimal 500 karakter.',
        ];
    }
}
