<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Requests;

use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An admin user: the add form and the edit page. When editing, an empty password
 * keeps the saved one, and nobody is asked for their own role. Active is not a
 * field; a new person is active and the list's switch owns it after that.
 */
class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(AdminAbility::ManageAdmins) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $person = $this->person();

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('admin_users', 'email')->ignore($person)],
            'role' => [
                $person !== null && $person->is($this->user('admin')) ? 'exclude' : 'required',
                Rule::in(array_keys($this->user('admin')->role->givable())),
            ],
            // bcrypt reads 72 bytes and ignores the rest.
            'password' => [$person === null ? 'required' : 'nullable', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the name.',
            'name.min' => 'Please enter the full name.',
            'name.max' => 'Keep the name under 120 characters.',
            'email.required' => 'Please enter the email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Keep the email address under 150 characters.',
            'email.unique' => 'Another admin user already has that email address.',
            'role.required' => 'Please choose a role.',
            'role.in' => 'Please choose a role from the list.',
            'password.required' => 'Please enter a password.',
            'password.min' => 'The password needs at least 8 characters.',
            'password.max' => 'Keep the password to 72 characters.',
            'password.confirmed' => 'The two passwords are not the same.',
        ];
    }

    public function personName(): string
    {
        return trim((string) $this->validated('name'));
    }

    public function email(): string
    {
        return (string) $this->validated('email');
    }

    public function role(): ?AdminRole
    {
        return AdminRole::tryFrom((string) $this->validated('role'));
    }

    public function newPassword(): ?string
    {
        $password = (string) $this->validated('password');

        return $password === '' ? null : $password;
    }

    private function person(): ?AdminUser
    {
        $person = $this->route('adminUser');

        return $person instanceof AdminUser ? $person : null;
    }
}
