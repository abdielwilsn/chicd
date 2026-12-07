<?php

namespace App\Http\Requests\Admin;

use App\Concerns\StaffMemberValidationRules;
use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffMemberRequest extends FormRequest
{
    use StaffMemberValidationRules;

    /**
     * Get the validation rules that apply to the request. Only administrators
     * who manage permissions may add another administrator, and only super
     * administrators may add a super administrator. The salary is in naira
     * and is only accepted from administrators who configure salaries.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $administrator = $this->user();

        $roles = match (true) {
            $administrator->isSuperAdmin() => UserRole::cases(),
            $administrator->hasPermission(Permission::ManagePermissions) => [UserRole::Staff, UserRole::Admin],
            default => [UserRole::Staff],
        };

        return [
            ...$this->staffMemberRules($administrator),
            'role' => ['required', Rule::in(array_map(fn (UserRole $role): string => $role->value, $roles))],
            'monthly_salary' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->staffMemberMessages(),
            'role.in' => 'You cannot give a new account this level of access.',
        ];
    }

    /**
     * The starting salary in kobo, when given by an administrator who may
     * configure salaries.
     */
    public function salaryInKobo(): ?int
    {
        if (! $this->filled('monthly_salary') || ! $this->user()->hasPermission(Permission::ConfigureSalaries)) {
            return null;
        }

        return (int) round((float) $this->validated('monthly_salary') * 100);
    }
}
