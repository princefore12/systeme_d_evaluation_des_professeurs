<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_DIRECTION_ITER) ?? false;
    }

    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'username' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($target),
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($target),
            ],

            'nom_complet' => [
                'required',
                'string',
                'max:150',
            ],

            'role' => [
                'required',
                Rule::in(User::ROLES),
            ],

            'fonction_qualite' => [
                'nullable',
                'string',
                'max:150',
            ],

            'filiere_id' => [
                'nullable',
                'integer',
                'exists:filieres,id',
                Rule::requiredIf(
                    $this->input('role') === User::ROLE_EVALUATEUR
                ),
            ],

            'enseignant_lie_id' => [
                'nullable',
                'integer',
                'exists:enseignants,id',
            ],
        ];
    }
}