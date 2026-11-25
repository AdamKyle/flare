<?php

namespace App\Game\Info\WhosPlaying\Requests;

use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnlineCharactersRequest extends FormRequest
{
    /**
     * Allow every visitor to request the public character list.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the period, page size and page of the character list.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'period' => ['required', Rule::enum(WhosPlayingPeriod::class)],
            'per_page' => ['required', 'integer', 'min:1', 'max:50'],
            'page' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Default the period to online now, the page size to ten and the page to the first.
     *
     * @return void
     */
    public function prepareForValidation(): void
    {
        $this->merge([
            'period' => $this->input('period', WhosPlayingPeriod::NOW->value),
            'per_page' => $this->input('per_page', 10),
            'page' => $this->input('page', 1),
        ]);
    }
}
