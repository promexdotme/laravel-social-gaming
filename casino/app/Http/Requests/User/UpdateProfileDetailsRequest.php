<?php

namespace VanguardLTE\Http\Requests\User;

use VanguardLTE\Http\Requests\Request;

class UpdateProfileDetailsRequest extends Request
{
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            'birthday' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'language' => ['sometimes', 'nullable', 'string', 'regex:/^[a-zA-Z0-9_-]{2,10}$/D'],
        ];
    }
}
