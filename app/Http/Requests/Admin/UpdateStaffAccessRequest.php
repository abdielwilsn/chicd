<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStaffAccessRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(UserRole::class)],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)],
        ];
    }

    /**
     * Stop administrators changing their own access, and stop a restricted
     * administrator who manages permissions from changing a super
     * administrator, making one, or granting a permission they do not have.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $member */
                $member = $this->route('user');
                $administrator = $this->user();

                if ($member->is($administrator)) {
                    $validator->errors()->add('role', 'You cannot change your own access. Ask another super administrator.');

                    return;
                }

                if ($administrator->isSuperAdmin()) {
                    return;
                }

                if ($member->isSuperAdmin() || $this->role() === UserRole::SuperAdmin) {
                    $validator->errors()->add('role', 'Only a super administrator can give or remove complete access.');
                } elseif (array_diff($this->permissionValues(), $administrator->grantedPermissions()) !== []) {
                    $validator->errors()->add('permissions', 'You can only give permissions that you have yourself.');
                }
            },
        ];
    }

    /**
     * The chosen access level.
     */
    public function role(): UserRole
    {
        return UserRole::from($this->string('role')->toString());
    }

    /**
     * The ticked permissions with the ones they imply. Only restricted
     * administrators keep a list; the other levels do not use one.
     *
     * @return list<string>|null
     */
    public function permissionValues(): ?array
    {
        if ($this->role() !== UserRole::Admin) {
            return null;
        }

        return Permission::withImplied(array_map(
            fn (string $value): Permission => Permission::from($value),
            $this->validated('permissions', []),
        ));
    }
}
