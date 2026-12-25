<?php

namespace App\Game\Character\CharacterInventory\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventoryMultiRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'mode' => 'required|in:include',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ];
    }

    /**
     * Get the validation messages for the selection mode and ids.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'The selection mode is required.',
            'mode.in' => 'The selection mode must be include.',
            'ids.array' => 'The ids field must be an array of integers.',
            'ids.*.integer' => 'Each value in ids must be an integer.',
        ];
    }
}
