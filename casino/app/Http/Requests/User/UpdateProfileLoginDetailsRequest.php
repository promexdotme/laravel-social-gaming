<?php

namespace VanguardLTE\Http\Requests\User;

use Illuminate\Validation\Rule;

class UpdateProfileLoginDetailsRequest extends UpdateLoginDetailsRequest
{
    public function rules(): array
    {
        $user = $this->user();

        return [
            'username' => ['sometimes', 'nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9]+$/D', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['sometimes', 'nullable', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'max:72', 'confirmed'],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }
}
