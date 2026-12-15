<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * Keep at least one Owner: the last active Owner cannot delete their
     * own account.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if ($user->isOwner() && ! User::query()->where('role', UserRole::Owner)->whereNull('deactivated_at')->whereKeyNot($user->id)->exists()) {
                    $validator->errors()->add('password', 'You are the only Owner, so your account cannot be deleted. Make someone else an Owner first.');
                }
            },
        ];
    }
}
