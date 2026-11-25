<?php

namespace App\Game\Info\WhosPlaying\Requests;

use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChartPeriodRequest extends FormRequest
{
    /**
     * Allow every visitor to request the public charts.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the chart period, which cannot be online now because a chart needs days to plot.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'period' => ['required', Rule::enum(WhosPlayingPeriod::class)->except([WhosPlayingPeriod::NOW])],
        ];
    }

    /**
     * Default the chart period to the last seven days.
     *
     * @return void
     */
    public function prepareForValidation(): void
    {
        $this->merge([
            'period' => $this->input('period', WhosPlayingPeriod::LAST_SEVEN_DAYS->value),
        ]);
    }
}
