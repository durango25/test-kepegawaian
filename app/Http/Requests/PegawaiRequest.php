<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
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
        if ($route == 'pegawai.store') {
            $rules = [
                'nama' => ['required', 'string', 'max:150'],
                'gelar' => ['required', Rule::in(['SMA', 'D3', 'S1', 'S2'])],
                'id_jabatan' => ['required', 'integer', 'exists:jabatan,id_jabatan'],
            ];
        } elseif ($route == 'pegawai.update') {
            $rules = [
                'nama' => ['required', 'string', 'max:150'],
                'gelar' => ['required', Rule::in(['SMA', 'D3', 'S1', 'S2'])],
                'id_jabatan' => ['required', 'integer', 'exists:jabatan,id_jabatan'],
            ];
        } elseif ($route == 'pegawai.destroy') {
            if ($form == 'bulk') {
                $rules = [
                    'ids' => ['required', 'array'],
                ];
            } else {
                $rules = [
                    'id' => ['required'],
                ];
            }
        } elseif ($route == 'pegawai.export') {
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

            'id.required' => 'Mohon sertakan :attribute !',
            'ids.required' => 'Mohon sertakan :attribute !',

            'ext.in' => ':attribute tidak tersedia !'
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'id' => 'ID Pegawai',
            'ids' => 'IDs Pegawai',
            'nama' => 'Nama Pegawai',
            'gelar' => 'Gelar',
            'id_jabatan' => 'ID Jabatan',
        ];
        return $attributes;
    }
}
