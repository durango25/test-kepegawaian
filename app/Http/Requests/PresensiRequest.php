<?php

namespace App\Http\Requests;

use App\Models\Presensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PresensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */

    public function rules(): array
    {
        $route = request()->route()->getName();
        $form = request()->form;
        $rules = [];
        if ($route == 'presensi.store') {
            $rules = [
                'id_pegawai' => ['required', 'integer', 'exists:pegawai,id_pegawai'],
                'tanggal' => [
                    'required',
                    'date',
                    Rule::unique('presensi', 'tanggal')
                        ->where('id_pegawai', $this->input('id_pegawai')),
                ],
                'status_hadir' => ['required', Rule::in(['hadir', 'alpa'])],
                'jam_masuk' => ['required', 'date_format:H:i:s', 'required_if:status_hadir,hadir'],
                'jam_keluar' => ['required', 'date_format:H:i:s', 'required_if:status_hadir,hadir'],
                'jam_masuk_normal' => ['nullable', 'date_format:H:i:s'],
                'jam_keluar_normal' => ['nullable', 'date_format:H:i:s'],

                'terlambat_menit' => ['nullable', 'integer'],
                'lembur_menit' => ['nullable', 'integer'],
            ];
        } elseif ($route == 'presensi.update') {

            $id = $this->route('id');
            $idPegawai = Presensi::find($id)?->id_pegawai;

            $rules = [
                // id_pegawai sengaja tidak boleh diubah lewat update,
                // satu baris presensi tetap milik pegawai yang sama.
                'tanggal' => [
                    'sometimes',
                    'required',
                    'date',
                    Rule::unique('presensi', 'tanggal')
                        ->where('id_pegawai', $idPegawai)
                        ->ignore($id, 'id_presensi'),
                ],
                'status_hadir' => ['sometimes', 'required', Rule::in(['hadir', 'alpa'])],
                'jam_masuk' => ['required', 'date_format:H:i:s'],
                'jam_keluar' => ['required', 'date_format:H:i:s'],
                'jam_masuk_normal' => ['nullable', 'date_format:H:i:s'],
                'jam_keluar_normal' => ['nullable', 'date_format:H:i:s'],

                'terlambat_menit' => ['nullable', 'integer'],
                'lembur_menit' => ['nullable', 'integer'],
            ];
        } elseif ($route == 'presensi.destroy') {
            if ($form == 'bulk') {
                $rules = [
                    'ids' => ['required', 'array'],
                ];
            } else {
                $rules = [
                    'id' => ['required'],
                ];
            }
        } elseif ($route == 'presensi.export') {
            $rules = [
                'ext' => ['required', 'in:pdf,xlsx'],
            ];
        }
        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute mohon diisi !',
            'max' => ':attribute max :max karakter !',
            'min' => ':attribute min :min karakter !',
            'string' => 'Tipe :attribute harus berupa string !',
            'numeric' => ':attribute hanya boleh mengandung angka !',
            'in' => 'Value dari :attribute tidak valid !',
            'exists' => ':attribute tidak tersedia !',

            'tanggal.unique' => 'Presensi untuk pegawai dan tanggal ini sudah ada.',
            'jam_masuk.required_if' => ':attribute wajib diisi jika status hadir.',
            'jam_keluar.required_if' => ':attribute wajib diisi jika status hadir.',


            'id.required' => 'Mohon sertakan :attribute !',
            'ids.required' => 'Mohon sertakan :attribute !',

            'ext.in' => ':attribute tidak tersedia !'
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'id' => 'ID Presensi',
            'ids' => 'IDs Presensi',
            'id_pegawai' => 'ID Pegawai',
            'tanggal' => 'Tanggal',
            'status_hadir' => 'Status Hadir',
            'jam_masuk' => 'Jam Masuk',
            'jam_keluar' => 'Jam Keluar',
            'jam_masuk_normal' => 'Jam Masuk Normal',
            'jam_keluar_normal' => 'Jam Keluar Normal',
            'terlambat_menit' => 'Terlambat (menit)',
            'lembur_menit' => 'Lembur (menit)',
            'ext' => 'Ekstensi File',
        ];
        return $attributes;
    }
}
