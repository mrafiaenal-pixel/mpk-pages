<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\WorkProgram;
use App\Services\WorkProgramStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(User::penilaiSekbidRoles()) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unique = Rule::unique('tb_program_kerja', 'nama_progja');
        $kegiatan = $this->route('kegiatan');

        if ($kegiatan instanceof WorkProgram) {
            $unique->ignore($kegiatan->getKey());
        }

        return [
            'nama_progja' => ['required', 'string', 'max:200', $unique],
            'deskripsi_progja' => ['required', 'string', 'max:2000'],
            'status_progja' => ['required', Rule::in(WorkProgramStatus::statuses())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_progja.required' => 'Nama kegiatan wajib diisi.',
            'nama_progja.unique' => 'Kegiatan dengan nama tersebut sudah tersedia.',
            'deskripsi_progja.required' => 'Deskripsi kegiatan wajib diisi.',
            'status_progja.required' => 'Status kegiatan wajib dipilih.',
        ];
    }
}
