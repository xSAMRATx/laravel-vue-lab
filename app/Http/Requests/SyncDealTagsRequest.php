<?php

/*
 * SyncDealTagsRequest — rules for PUT /api/deals/{deal}/tags (level 70).
 * Flow: Vue sends the ticked checkboxes → Laravel checks every id really is a tag
 * → DealTagController syncs. A made-up tag id gets a 422, never a broken pivot row.
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncDealTagsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // open like levels 1–44; the controller still hides owned deals (404)
    }

    public function rules(): array
    {
        return [
            'tags' => ['present', 'array', 'max:50'], // present = send [] to detach every tag
            'tags.*.id' => ['required', 'integer', 'distinct', 'exists:tags,id'],
            'tags.*.is_featured' => ['sometimes', 'boolean'], // the pivot data
        ];
    }

    public function messages(): array
    {
        return [
            'tags.*.id.exists' => 'That tag does not exist.',
            'tags.*.id.distinct' => 'Each tag may be sent only once.',
        ];
    }
}
