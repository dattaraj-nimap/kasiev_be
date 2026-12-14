<?php

namespace App\Http\Requests;

use App\Models\Agency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgencyOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_agencies') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $agency = $this->route('agency');
        $ownerUserId = $agency instanceof Agency
            ? $agency->memberships()
                ->whereHas('roles', fn ($query) => $query->where('slug', 'agent-admin-owner'))
                ->value('user_id')
            : null;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ownerUserId)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'membership_status' => ['sometimes', 'required', Rule::in(['active', 'suspended'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }
}
