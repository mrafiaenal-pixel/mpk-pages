<?php

namespace App\Http\Requests;

use App\Models\Assesment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateSekbidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canValidatePenilaian() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_sekbid' => ['required', 'integer', 'exists:tb_sekbid,id'],
            'periode_bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'status_validasi' => ['required', Rule::in([Assesment::VALIDASI_DISETUJUI, Assesment::VALIDASI_DITOLAK])],
            'catatan_validasi' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_sekbid.required' => 'Seksi bidang wajib dipilih.',
            'id_sekbid.exists' => 'Seksi bidang tidak ditemukan.',
            'periode_bulan.required' => 'Periode bulan wajib dipilih.',
            'periode_bulan.regex' => 'Format periode bulan harus YYYY-MM.',
            'status_validasi.required' => 'Status validasi wajib dipilih.',
            'status_validasi.in' => 'Status validasi harus disetujui atau ditolak.',
            'catatan_validasi.max' => 'Catatan validasi maksimal 1000 karakter.',
        ];
    }
}
