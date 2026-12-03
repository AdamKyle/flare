<?php

namespace App\Game\Maps\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MapPlayersRequest extends FormRequest
{
    /**
     * Allow the request because the route middleware already ties it to the logged in character.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the page size, the page and the search text of the players on this map list.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'per_page' => ['required', 'integer', 'min:1', 'max:50'],
            'page' => ['required', 'integer', 'min:1'],
            'search_text' => ['nullable', 'string'],
        ];
    }

    /**
     * Default the page size to ten and the page to the first.
     *
     * @return void
     */
    public function prepareForValidation(): void
    {
        $this->merge([
            'per_page' => $this->input('per_page', 10),
            'page' => $this->input('page', 1),
        ]);
    }
}
