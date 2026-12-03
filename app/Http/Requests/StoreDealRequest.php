<?php

/*
 * StoreDealRequest — the validation rules for creating a deal.
 * Flow: POST /api/deals → Laravel runs rules() BEFORE DealController@store.
 * Invalid? Laravel answers 422 with {"message": ..., "errors": {"title": ["..."]}} and Vue shows them (level 14).
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDealRequest extends FormRequest
{
    // Who may send this request? Everyone. The login and permission checks for owned deals
    // happen in OwnedDealController + DealPolicy (module 6, level 51), not here.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'active' => ['sometimes', 'boolean'], // "sometimes" = only check it when it was sent
        ];
    }

    // Friendlier error texts than the defaults.
    public function messages(): array
    {
        return [
            'title.required' => 'Please give the deal a title.',
            'price.min' => 'Price must be at least 1 Taka.',
        ];
    }
}
