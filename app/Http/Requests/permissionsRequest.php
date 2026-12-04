<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class permissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage permissions') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($this->route('permission')),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $permission = $this->route('permission');
            $administrativeNames = collect([
                is_object($permission) ? $permission->name : null,
                trim((string) $this->input('name')),
            ])
                ->filter(fn ($name): bool => is_string($name)
                    && Str::startsWith(Str::lower($name), 'manage '))
                ->unique();

            $hasUnauthorizedAdministrativeName = $administrativeNames->contains(
                fn (string $name): bool => ! $this->user()->can($name)
                    && ! $this->user()->can('manage system permissions')
            );

            if ($hasUnauthorizedAdministrativeName) {
                $validator->errors()->add(
                    'name',
                    'You are not authorized to manage this administrative capability.'
                );
            }
        });
    }
}
