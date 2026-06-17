<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

use Illuminate\Validation\Rules\Password;
use App\Rules\LowercaseRule;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation()
    {
        $phone = preg_replace('/\D/', '', $this->phone_number); // buang semua non-digit
        if (Str::startsWith($phone, '0')) {
            $phone = substr($phone, 1); // buang 0 di depan jika ada
        }
        if (!Str::startsWith($phone, '62')) {
            $phone = '62' . $phone; // tambahkan 62 di depan jika belum ada
        }
        $this->merge([
            'phone_number' => $this->phone_number ? $phone : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */

    protected function passwordRules()
    {
        return ['required', 'string', Password::min(6)->mixedCase()->numbers()->symbols()];
        // return ['required', 'string', (new Password)->length(6)->requireUppercase()->requireNumeric()->requireSpecialCharacter()]; // If use Fortify
    }

    public function rules(): array
    {
        $route = request()->route()->getName();
        $form = request()->form;
        $rules = [];
        if ($route == 'users.create') {
            $rules = [
                'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:1024'],
                'name' => ['required', 'regex:/^[a-zA-Z.\s]+$/', 'max:255'],
                'phone_number' => ['required', 'numeric', 'regex:/^62[0-9]{9,14}$/'],
                'level' => ['required', 'in:1,2'], // (Use this if user level is statically defined)
                'username' => ['required', 'regex:/^[a-zA-Z0-9_-]+$/', 'lowercase', 'max:25', 'unique:users'],
                // 'username' => ['required', 'alpha_num', 'lowercase', 'max:25', 'regex:/^\S*$/u', 'unique:users'], // Old
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => $this->passwordRules(),
            ];
        } elseif ($route == 'users.update') {
            $rules = [
                'id' => ['required'],
                'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:1024'],
                'name' => ['required', 'regex:/^[a-zA-Z.\s]+$/', 'max:255'],
                'phone_number' => ['required', 'numeric', 'regex:/^62[0-9]{9,14}$/'],
                'level' => ['required', 'in:1,2'], // (Use this if user level is statically defined)
                'username' => ['required', 'regex:/^[a-zA-Z0-9_-]+$/', 'lowercase', 'max:25', Rule::unique('users')->ignore(request()->id)],
                // 'username' => ['required', 'alpha_num', 'lowercase', 'max:25', 'regex:/^\S*$/u', Rule::unique('users')->ignore(request()->id)], // Old
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore(request()->id)],
                'active_status' => ['required', 'boolean']
            ];
        } elseif ($route == 'users.delete-photo') {
            $rules = [
                'id' => ['required'],
            ];
        } elseif ($route == 'users.nonactive' or $route == 'users.delete' or $route == 'users.force-delete' or $route == 'users.restore' or $route == 'users.reset-password' or $route == 'users.reset-two-factor') {
            if ($form == 'bulk') {
                $rules = [
                    'ids' => ['required', 'array'],
                ];
            } else {
                $rules = [
                    'id' => ['required'],
                ];
            }
        } elseif ($route == 'users.export') {
            $rules = [
                'ext' => ['required', 'in:pdf,xlsx'],
                'level' => [
                    'nullable',
                    'in:1,2'
                ],
                'status' => ['nullable', 'boolean']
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
            'email' => 'Format :attribute tidak valid !',
            'url' => 'Format :attribute tidak valid !',
            'unique' => ':attribute sudah terdaftar, silahkan ganti dan ulangi !',
            'in' => 'Value dari :attribute tidak valid !',
            'boolean' => 'Value dari :attribute tidak valid !',
            'array' => 'Format :attribute tidak valid, harus dalam bentuk array !',
            'alpha_num' => ':attribute hanya boleh mengandung huruf dan angka !',
            'regex' => 'Format :attribute tidak valid !',
            'username.regex' => ':attribute hanya boleh mengandung huruf, angka, underscore (_) dan strip (-) !',

            'file' => ':attribute harus diisi melalui input tipe file !',
            'image' => 'Tipe :attribute harus berupa image !',
            'mimes' => 'Ekstensi :attribute yang diperbolehkan hanya : :values !',
            'mimetypes' => 'Mimetype :attribute tidak valid !',
            'photo.max' => 'Max ukuran :attribute adalah :max kb !',
            'phone_number.regex' => ':attribute harus diawali dengan 62 + xxxxx, (9-14 Digit) !',

            'password.mixed' => ':attribute membutuhkan setidaknya satu huruf besar dan satu huruf kecil !',
            'password.symbols' => ':attribute membutuhkan setidaknya satu spesial karakter !',
            'password.numbers' => ':attribute membutuhkan setidaknya satu angka !',

            'id.required' => 'Mohon sertakan :attribute !',
            'ids.required' => 'Mohon sertakan :attribute !',

            'ext.in' => ':attribute tidak tersedia !'
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'id' => 'ID Pengguna',
            'ids' => 'IDs Pengguna',
            'name' => 'Nama',
            'phone_number' => 'No. HP',
            'username' => 'Username',
            'level' => 'Level',
            'email' => 'Email',
            'password' => 'Password',
            'photo' => 'Foto',
            'active_status' => 'Status Akun',

            'ext' => 'Ekstensi',
            'status' => 'Status Akun',
        ];
        return $attributes;
    }
}
