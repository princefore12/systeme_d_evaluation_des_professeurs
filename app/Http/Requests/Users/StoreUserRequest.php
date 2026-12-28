<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_DIRECTION_ITER) ?? false;
    }

    public function rules(): array
    {
        return [
            'username' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                'unique:users,username',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
                'unique:users,email',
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

            'password' => [
                'required',
                'string',
                'min:12',
                'confirmed',
            ],
        ];
    }
}