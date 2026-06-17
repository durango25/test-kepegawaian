<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JabatanRequest extends FormRequest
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
        if ($route == 'jabatan.store') {
            $rules = [
                'nama_jabatan' => ['required', 'string', 'max:100'],
                'gaji_pokok' => ['required', 'numeric', 'min:0'],
            ];
        } elseif ($route == 'jabatan.update') {
            $rules = [
                'nama_jabatan' => ['required', 'string', 'max:100'],
                'gaji_pokok' => ['required', 'numeric', 'min:0'],
            ];
        } elseif ($route == 'jabatan.destroy') {
            if ($form == 'bulk') {
                $rules = [
                    'ids' => ['required', 'array'],
                ];
            } else {
                $rules = [
                    'id' => ['required'],
                ];
            }
        } elseif ($route == 'jabatan.export') {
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

            'id.required' => 'Mohon sertakan :attribute !',
            'ids.required' => 'Mohon sertakan :attribute !',

            'ext.in' => ':attribute tidak tersedia !'
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'id' => 'ID Jabatan',
            'ids' => 'IDs Jabatan',
            'nama_jabatan' => 'Nama Jabatan',
            'gaji_pokok' => 'Gaji Pokok',
        ];
        return $attributes;
    }
}
