<?php

namespace App\Rules;

use App\Models\Role;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The owner role can only be granted by an owner.
 */
class AssignableRole implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isOwnerRole = Role::query()->whereKey($value)->where('name', Role::OWNER_ROLE)->exists();

        if ($isOwnerRole && ! auth()->user()?->isOwner()) {
            $fail(__('Only an owner can assign the owner role.'));
        }
    }
}
