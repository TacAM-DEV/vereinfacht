<?php

namespace App\JsonApi\V1\Users;

use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use LaravelJsonApi\Validation\Rule as JsonApiRule;
use LaravelJsonApi\Laravel\Http\Requests\ResourceRequest;

class UserRequest extends ResourceRequest
{
    /**
     * Get the validation rules for the resource.
     */
    public function rules(): array
    {
        $userId = $this->model()?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($userId)
            ],
            'password' => [
                $this->isCreating() ? 'required' : 'nullable',
                'string',
                'min:8',
                'max:255'
            ],
            'preferredLocale' => ['required', 'string', 'max:2', 'in:en,de'],
            'club' => [$this->isCreating() ? 'required' : 'nullable', JsonApiRule::toOne()],
            'roles' => ['required', JsonApiRule::toMany(), $this->superAdminRoleRule()],
        ];
    }

    /**
     * Only super admins may assign the super admin role.
     */
    private function superAdminRoleRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $user = $this->user();

            if ($user instanceof User && $user->isSuperAdmin()) {
                return;
            }

            $roleIds = collect($value)->pluck('id')->filter()->all();

            if (Role::whereIn('id', $roleIds)->where('name', 'super admin')->exists()) {
                $fail(__('validation.custom.roles.super_admin'));
            }
        };
    }
}
