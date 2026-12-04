<?php

/*
 * TripIndexRequest — checks the list options in the URL before TripController@index runs (levels 56–59).
 * Flow: GET /api/trips?search=bang&active=1&min_price=10000&sort=price&direction=desc&page=2
 *       → rules() below → bad value? 422 with the errors, and the controller never runs.
 * Why: everything in a URL can be typed by anyone. A whitelist ("in:") means only the columns
 *      we chose can be sorted — never "?sort=password" or a piece of SQL.
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TripIndexRequest extends FormRequest
{
    // The only columns you may sort by. Used by the rule below AND by the Vue sort menu (via the API).
    public const SORTS = ['departs_on', 'price', 'title', 'nights'];

    public function authorize(): bool
    {
        return true; // a public, read-only list
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string', 'max:60'],
            'city' => ['sometimes', 'nullable', 'string', 'max:60'],
            'active' => ['sometimes', 'nullable', 'boolean'],          // accepts 1/0, true/false
            'min_price' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'max_price' => ['sometimes', 'nullable', 'integer', 'min:0'], // max ≥ min is checked in after() below
            'sort' => ['sometimes', 'in:'.implode(',', self::SORTS)],   // the whitelist
            'direction' => ['sometimes', 'in:asc,desc'],
        ];
    }

    public function messages(): array
    {
        return [
            'sort.in' => 'You can sort by: '.implode(', ', self::SORTS).'.',
        ];
    }

    // Checks that need TWO fields run after the normal rules. (Laravel's "gte:min_price" rule
    // fails when min_price is empty, so we only compare when both prices were sent.)
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $min = $this->input('min_price');
                $max = $this->input('max_price');

                if (is_numeric($min) && is_numeric($max) && $max < $min) {
                    $validator->errors()->add('max_price', 'The highest price must be at least the lowest price.');
                }
            },
        ];
    }
}
