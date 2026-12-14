<?php

/*
 * ReorderDealsRequest — rules for PUT /api/deal-order (level 72, vuedraggable).
 * Flow: Vue sends the deal ids in their new top-to-bottom order → Laravel checks the
 * list is real ids, no duplicates → DealOrderController writes sort_order 1, 2, 3…
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderDealsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // open like levels 1–44; the controller only reorders lab deals
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct', 'exists:deals,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.*.exists' => 'One of those deals does not exist.',
            'ids.*.distinct' => 'Each deal may appear only once in the order.',
        ];
    }
}
