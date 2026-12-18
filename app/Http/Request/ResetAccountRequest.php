<?php

namespace App\Http\Request;

use App\Game\Core\Rules\BaseGameClass;
use Illuminate\Foundation\Http\FormRequest;

class ResetAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for the race and class a character is re-rolled into.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'race' => ['nullable', 'integer', 'exists:game_races,id'],
            'class' => ['nullable', 'integer', new BaseGameClass],
        ];
    }
}
