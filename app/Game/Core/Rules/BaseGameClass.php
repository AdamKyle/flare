<?php

namespace App\Game\Core\Rules;

use App\Flare\Models\GameClass;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BaseGameClass implements ValidationRule
{
    /**
     * Validate that the given id is a game class that needs no other class unlocked first.
     *
     * @param string $attribute
     * @param mixed $value
     * @param Closure $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isBaseClass = GameClass::whereKey($value)
            ->whereNull('primary_required_class_id')
            ->whereNull('secondary_required_class_id')
            ->exists();

        if (! $isBaseClass) {
            $fail('The selected class is not available.');
        }
    }
}
