<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role && $this->user()->role->nama_role === 'SuperAdmin';
    }

    public function rules(): array
    {
        $userId = $this->route('user') ? $this->route('user')->id : null;

        return [
            'username_login' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('users', 'username_login')->ignore($userId),
            ],
            'role_id'    => ['required', 'integer', 'exists:roles,id'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'password'   => [$userId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active'  => ['nullable', 'boolean'],
        ];
    }
}