<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('usuario') !== null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'role' => ['required', Rule::in([User::ROLE_ADMINISTRATOR, User::ROLE_OPERATOR])],
            'password' => [$isUpdate ? 'nullable' : 'required', 'confirmed', Password::min(12)],
        ];
    }
}
