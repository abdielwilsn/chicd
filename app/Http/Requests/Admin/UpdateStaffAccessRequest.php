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
     * Stop administrators changing their own access, protect the Owner and
     * Chief Admin accounts from those below them, and stop an administrator
     * giving a level or a permission they cannot give.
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
                    $validator->errors()->add('role', 'You cannot change your own access. Ask a Chief Admin or the Owner.');

                    return;
                }

                if (($reason = $administrator->protectedAccountReason($member)) !== null) {
                    $validator->errors()->add('role', $reason);
                } elseif (! in_array($this->role(), $administrator->assignableRoles(), true)) {
                    $validator->errors()->add('role', $this->role() === UserRole::Owner
                        ? 'Only an Owner can make someone an Owner.'
                        : 'Only a Chief Admin or the Owner can give full access.');
                } elseif (! $administrator->hasFullAccess() && array_diff($this->permissionValues() ?? [], $administrator->grantedPermissions()) !== []) {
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
     * The ticked permissions with the ones they imply. Only administrators
     * without full access keep a list; the other levels do not use one.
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
